import { router } from '@inertiajs/react';
import { useState } from 'react';

/** Opens or closes guest replies, before or after publishing. Received replies are kept. */
export function RsvpAvailability({ eventId, open }: { eventId: string; open: boolean }) {
    const [processing, setProcessing] = useState(false);
    const [failed, setFailed] = useState(false);

    function toggle(): void {
        setFailed(false);
        router.patch(`/app/events/${eventId}/rsvps/availability`, { enabled: !open }, {
            only: ['event'], preserveScroll: true, preserveState: true,
            onStart: () => setProcessing(true),
            onError: () => setFailed(true),
            onFinish: () => setProcessing(false),
        });
    }

    return <section className="my-6 flex flex-wrap items-center justify-between gap-4 rounded border border-methaq-border bg-white p-5" aria-labelledby="rsvp-availability-title">
        <div className="min-w-0 flex-1 basis-60">
            <h2 id="rsvp-availability-title" className="m-0 text-base font-semibold text-methaq-ink">تأكيد الحضور</h2>
            <p className="m-0 mt-1 text-sm leading-7 text-methaq-muted" role="status">{open ? 'مفعّل: يظهر نموذج تأكيد الحضور أسفل الدعوة.' : 'ملغى: لا يظهر النموذج للضيوف. الردود السابقة محفوظة.'}</p>
            {failed && <p className="m-0 mt-1 text-sm text-red-800" role="alert">تعذّر الحفظ. حاولي مجدداً.</p>}
        </div>
        <button type="button" className="min-h-11 cursor-pointer rounded border border-methaq-primary bg-transparent px-5 text-sm text-methaq-primary disabled:cursor-default disabled:opacity-50" disabled={processing} onClick={toggle}>{processing ? 'جارٍ الحفظ…' : open ? 'إلغاء تأكيد الحضور' : 'تفعيل تأكيد الحضور'}</button>
    </section>;
}
