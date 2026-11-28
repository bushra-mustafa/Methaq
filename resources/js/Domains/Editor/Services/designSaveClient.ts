import { parseDesignSnapshot, parseSaveDesignPayload } from './DesignDocumentSerializer.ts';
import type { DesignSnapshot, SaveDesignPayload } from '../../../Types/DesignDocument';

interface JsonResponse {
    ok: boolean;
    status: number;
    json(): Promise<unknown>;
}

export class DesignSaveConflictError extends Error {
    public readonly snapshot: DesignSnapshot;

    public constructor(snapshot: DesignSnapshot) {
        super('حُفظ تعديل أحدث من جلسة أخرى.');
        this.name = 'DesignSaveConflictError';
        this.snapshot = snapshot;
    }
}

export class DesignSaveError extends Error {
    public readonly status: number | null;

    public constructor(message: string, status: number | null = null) {
        super(message);
        this.name = 'DesignSaveError';
        this.status = status;
    }
}

function csrfToken(): string {
    const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));
    if (!cookie) return '';

    return decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));
}

function record(value: unknown): Record<string, unknown> | null {
    return typeof value === 'object' && value !== null && !Array.isArray(value)
        ? value as Record<string, unknown>
        : null;
}

function responseMessage(value: unknown): string | null {
    const payload = record(value);
    if (typeof payload?.message === 'string' && payload.message.length <= 300) return payload.message;

    return null;
}

async function readJson(response: JsonResponse): Promise<unknown> {
    try {
        return await response.json();
    } catch {
        return null;
    }
}

export const SAVE_TIMEOUT_MS = 25_000;
const SAVE_TIMEOUT_MESSAGE = 'تأخر الحفظ. حاول مرة أخرى.';

/**
 * Saves the whole document. A request still running after `timeoutMs` is aborted and reported as a
 * retryable error; a cancellation by the caller is passed through untouched.
 */
export async function saveDesign(endpoint: string, payload: SaveDesignPayload, signal: AbortSignal, timeoutMs: number = SAVE_TIMEOUT_MS): Promise<DesignSnapshot> {
    const validated = parseSaveDesignPayload(payload);
    const request = new AbortController();
    let timedOut = false;
    const abortWithCaller = (): void => request.abort();
    if (signal.aborted) request.abort();
    else signal.addEventListener('abort', abortWithCaller, { once: true });
    const timer = setTimeout(() => {
        timedOut = true;
        request.abort();
    }, timeoutMs);

    try {
        let response: Response;
        try {
            response = await fetch(endpoint, {
                method: 'PATCH',
                credentials: 'same-origin',
                signal: request.signal,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify(validated),
            });
        } catch (error: unknown) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                if (timedOut) throw new DesignSaveError(SAVE_TIMEOUT_MESSAGE);
                throw error;
            }
            throw new DesignSaveError('تعذّر الاتصال بالخادم. احتفظنا بتعديلاتك محلياً.');
        }

        const body = await readJson(response);
        if (timedOut) throw new DesignSaveError(SAVE_TIMEOUT_MESSAGE);
        if (response.status === 409) {
            const payloadRecord = record(body);
            throw new DesignSaveConflictError(parseDesignSnapshot(payloadRecord?.snapshot));
        }
        if (!response.ok) {
            throw new DesignSaveError(responseMessage(body) ?? 'تعذّر حفظ التصميم. حاولي مرة أخرى.', response.status);
        }

        return parseDesignSnapshot(body);
    } finally {
        clearTimeout(timer);
        signal.removeEventListener('abort', abortWithCaller);
    }
}
