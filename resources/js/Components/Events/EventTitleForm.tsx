import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const TITLE_MAX_LENGTH = 200;

/** Renames a draft in place, before or after payment, without touching its design or date. */
export function EventTitleForm({ eventId, title }: { eventId: string; title: string }) {
    const form = useForm({ title });

    function submit(submitEvent: FormEvent<HTMLFormElement>): void {
        submitEvent.preventDefault();
        form.patch(`/app/events/${eventId}/title`, { only: ['event'], preserveScroll: true, preserveState: true });
    }

    return <form className="flex w-full max-w-xl flex-col gap-2" onSubmit={submit} noValidate>
        <label className="text-sm text-methaq-ink" htmlFor="event-title">عنوان المناسبة</label>
        <div className="flex flex-wrap items-center gap-2">
            <input id="event-title" name="title" type="text" dir="auto" className="min-h-11 min-w-0 flex-1 rounded border border-methaq-border bg-white px-3 text-base text-methaq-ink" value={form.data.title} maxLength={TITLE_MAX_LENGTH} required onChange={(event) => { form.setData('title', event.target.value); form.clearErrors('title'); }} aria-invalid={Boolean(form.errors.title)} aria-describedby={form.errors.title ? 'event-title-error' : undefined} />
            <button className="min-h-11 cursor-pointer rounded border border-methaq-primary bg-methaq-primary px-5 text-sm text-white disabled:cursor-default disabled:opacity-50" type="submit" disabled={form.processing || form.data.title.trim() === title}>{form.processing ? 'جارٍ الحفظ…' : 'حفظ العنوان'}</button>
        </div>
        {form.errors.title && <small id="event-title-error" className="text-sm text-red-800" role="alert">{form.errors.title}</small>}
        <span className="text-sm text-methaq-muted" role="status">{form.recentlySuccessful ? 'تم حفظ العنوان.' : ''}</span>
    </form>;
}
