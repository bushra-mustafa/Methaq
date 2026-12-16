import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { LoadingState } from '../../../Components/Loading/Spinner';
import { pngFileFromDataUrl } from '../../Editor/Services/pngFileFromDataUrl';
import type { SharedPageProps } from '../../../Types/PageProps';
import type { AdministratorPublishStateDTO } from '../../../Types/PublishDTO';

interface AdministratorPublishPanelProps {
    eventId: string;
    publish: AdministratorPublishStateDTO;
    /** PNG data URL of the rendered card, or null while it is being prepared. */
    cardUrl: string | null;
    revision: number;
    expiryLabel: string;
}

/** An administrator publishes a customer's draft; without an approved payment a reason is required. The server re-checks everything. */
export function AdministratorPublishPanel({ eventId, publish, cardUrl, revision, expiryLabel }: AdministratorPublishPanelProps) {
    const { errors } = usePage<SharedPageProps>().props;
    const [reason, setReason] = useState('');
    const [confirming, setConfirming] = useState(false);
    const [sending, setSending] = useState(false);
    const [localError, setLocalError] = useState<string | null>(null);
    const ready = publish.canPublish && cardUrl !== null && !sending && (!publish.withoutPayment || reason.trim() !== '');
    const error = errors.publish ?? errors.reason ?? errors.render ?? errors.expectedRevision ?? localError;

    function submit(): void {
        if (cardUrl === null) return;
        setSending(true);
        setLocalError(null);
        try {
            router.post(
                `/app/studio/events/${eventId}/publish`,
                { render: pngFileFromDataUrl(cardUrl), expectedRevision: revision, reason: publish.withoutPayment ? reason.trim() : null },
                { forceFormData: true, preserveScroll: true, onFinish: () => { setSending(false); setConfirming(false); } },
            );
        } catch {
            setSending(false);
            setLocalError('تعذّر تجهيز صورة البطاقة. يُرجى تحديث الصفحة والمحاولة مرة أخرى.');
        }
    }

    if (publish.published) {
        return <section className="presentation-publish is-published" aria-labelledby="admin-publish-title">
            <h2 id="admin-publish-title">الدعوة منشورة</h2>
            <p role="status">الرابط يعمل الآن للضيوف حتى {expiryLabel}.</p>
            <div className="presentation-publish-link">
                <input readOnly dir="ltr" value={publish.invitationUrl} aria-label="رابط الدعوة" onFocus={(event) => event.currentTarget.select()} />
                <a href={publish.invitationUrl} target="_blank" rel="noreferrer">فتح الدعوة</a>
            </div>
        </section>;
    }

    return <section className="presentation-publish" aria-labelledby="admin-publish-title">
        <h2 id="admin-publish-title">نشر الدعوة</h2>
        {publish.blocker !== null && <p role="status">{publish.blocker}</p>}
        {publish.canPublish && <>
            {publish.withoutPayment
                ? <p className="presentation-publish-warning" role="note"><strong>هذه المناسبة غير مدفوعة.</strong> {publish.priceLabel ? `سعرها ${publish.priceLabel}. ` : ''}النشر الآن يفعّلها بدون دفع، ولا يُحسب أي مبلغ في الإيرادات.</p>
                : <p>الدفع معتمد لهذه المناسبة.</p>}
            <p>بعد النشر يفتح الرابط للضيوف حتى {expiryLabel}، ويُقفل تعديل التصميم عند صاحبة المناسبة.</p>
            {publish.willRemove.length > 0 && <p className="presentation-publish-warning" role="note">لن تظهر في النسخة المنشورة (غير متاحة في القالب): {publish.willRemove.join('، ')}.</p>}
            {publish.withoutPayment && <label className="admin-publish-reason">
                <span>سبب النشر بدون دفع</span>
                <textarea value={reason} maxLength={500} rows={3} required disabled={sending} placeholder="مثال: هدية، أو دفع نقدي" onChange={(event) => setReason(event.target.value)} />
                <small>يُسجَّل السبب في سجل التدقيق.</small>
            </label>}
            {cardUrl === null && <LoadingState message="نجهّز صورة البطاقة…" />}
            {!confirming
                ? <button type="button" disabled={!ready} onClick={() => setConfirming(true)}>نشر الدعوة</button>
                : <div className="presentation-publish-confirm" role="group" aria-label="تأكيد النشر">
                    <strong>{publish.withoutPayment ? 'تأكيد نشر الدعوة بدون دفع؟' : 'تأكيد نشر الدعوة الآن؟'}</strong>
                    <button type="button" disabled={!ready} onClick={submit}>{sending ? 'جاري النشر…' : publish.withoutPayment ? 'نعم، نشر بدون دفع' : 'نعم، نشر'}</button>
                    <button type="button" disabled={sending} onClick={() => setConfirming(false)}>إلغاء</button>
                </div>}
        </>}
        {error && <p className="presentation-publish-error" role="alert">{error}</p>}
    </section>;
}
