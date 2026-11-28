import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const TITLE_MAX_LENGTH = 200;

interface EventDetailsFormProps {
    eventId: string;
    title: string;
    eventDate: string;
    timezone: string;
    published: boolean;
}

interface EventDetailsData {
    title: string;
    event_date: string;
}

/**
 * Converts a UTC instant into the «Y-m-d\TH:i» value a datetime-local input expects, in the owner's timezone.
 */
function toZoneInputValue(isoValue: string, timezone: string): string {
    const formatter = new Intl.DateTimeFormat('en-US', {
        timeZone: timezone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    });
    const parts: Record<string, string> = {};
    for (const part of formatter.formatToParts(new Date(isoValue))) {
        parts[part.type] = part.value;
    }

    return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

export function EventDetailsForm({ eventId, title, eventDate, timezone, published }: EventDetailsFormProps) {
    const form = useForm<EventDetailsData>({ title, event_date: toZoneInputValue(eventDate, timezone) });

    function submit(submitEvent: FormEvent<HTMLFormElement>): void {
        submitEvent.preventDefault();
        form.transform((data) => (published ? { title: data.title } : data));
        form.patch(`/app/events/${eventId}/details`, { preserveScroll: true });
    }

    return <form className="flex w-full flex-col gap-4" onSubmit={submit} noValidate>
        <label className="account-field" htmlFor="details-title">
            <span>عنوان المناسبة</span>
            <input id="details-title" name="title" type="text" value={form.data.title} maxLength={TITLE_MAX_LENGTH} required onChange={(event) => { form.setData('title', event.target.value); form.clearErrors('title'); }} aria-invalid={Boolean(form.errors.title)} aria-describedby={form.errors.title ? 'details-title-error' : undefined} />
            {form.errors.title && <small id="details-title-error" role="alert">{form.errors.title}</small>}
        </label>
        <label className="account-field" htmlFor="details-event-date">
            <span>موعد المناسبة (بتوقيت ليبيا)</span>
            <input id="details-event-date" name="event_date" type="datetime-local" dir="ltr" value={form.data.event_date} disabled={published} required={!published} onChange={(event) => { form.setData('event_date', event.target.value); form.clearErrors('event_date'); }} aria-invalid={Boolean(form.errors.event_date)} aria-describedby={form.errors.event_date ? 'details-event-date-error' : undefined} />
            {form.errors.event_date && <small id="details-event-date-error" role="alert">{form.errors.event_date}</small>}
        </label>
        <div className="flex flex-wrap items-center gap-3">
            <button className="account-primary" type="submit" disabled={form.processing}>{form.processing ? 'جارٍ الحفظ…' : 'حفظ التفاصيل'}</button>
            {form.recentlySuccessful && <span role="status">تم حفظ التفاصيل.</span>}
        </div>
    </form>;
}
