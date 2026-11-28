import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState, type KeyboardEvent } from 'react';

interface DeleteEventPanelProps {
    eventId: string;
    eventTitle: string;
}

/**
 * Two-step deletion: the owner opens a confirmation dialog, focus moves into it, Escape or «إلغاء» returns focus to the trigger.
 */
export function DeleteEventPanel({ eventId, eventTitle }: DeleteEventPanelProps) {
    const [confirming, setConfirming] = useState(false);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const dialogRef = useRef<HTMLDivElement>(null);
    const wasConfirmingRef = useRef(false);
    const form = useForm({});

    useEffect(() => {
        if (confirming) {
            dialogRef.current?.querySelector<HTMLHeadingElement>('h3')?.focus();
        } else if (wasConfirmingRef.current) {
            triggerRef.current?.focus();
        }
        wasConfirmingRef.current = confirming;
    }, [confirming]);

    function cancel(): void {
        if (form.processing) {
            return;
        }
        setConfirming(false);
    }

    function handleKeyDown(event: KeyboardEvent<HTMLDivElement>): void {
        if (event.key === 'Escape') {
            event.preventDefault();
            cancel();
            return;
        }
        if (event.key !== 'Tab' || !dialogRef.current) return;
        // Keep Tab and Shift+Tab inside the dialog so focus never reaches the page behind it.
        const focusable = Array.from(dialogRef.current.querySelectorAll<HTMLElement>('button:not([disabled])'));
        const first = focusable.at(0);
        const last = focusable.at(-1);
        if (!first || !last) return;
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function destroy(): void {
        form.delete(`/app/events/${eventId}`);
    }

    if (!confirming) {
        return <div className="flex w-full flex-col gap-2">
            <button ref={triggerRef} className="account-danger" type="button" onClick={() => setConfirming(true)}>حذف المناسبة</button>
        </div>;
    }

    return <div ref={dialogRef} className="flex w-full flex-col gap-3" role="alertdialog" aria-labelledby="delete-event-title" aria-describedby="delete-event-description" onKeyDown={handleKeyDown}>
        <h3 id="delete-event-title" tabIndex={-1} className="text-base font-bold">حذف «{eventTitle}»؟</h3>
        <p id="delete-event-description" className="text-sm">لا يمكن التراجع عن حذف المناسبة.</p>
        {form.hasErrors && <p role="alert" className="account-error">تعذّر حذف المناسبة. حاولي مرة أخرى.</p>}
        <div className="flex flex-wrap items-center gap-3">
            <button className="account-danger" type="button" onClick={destroy} disabled={form.processing}>{form.processing ? 'جارٍ الحذف…' : 'تأكيد الحذف'}</button>
            <button className="account-secondary" type="button" onClick={cancel} disabled={form.processing}>إلغاء</button>
        </div>
    </div>;
}
