import { InvitationProgressPanel } from '../../../Domains/Events/Components/InvitationProgressPanel';
import type { InvitationProgress } from '../../../Types/InvitationProgress';
import Thumbnail from '../../../Components/Thumbnail';
import { DeleteEventPanel } from '../../../Components/Events/DeleteEventPanel';
import { EventDetailsForm } from '../../../Components/Events/EventDetailsForm';
import { EventTitleForm } from '../../../Components/Events/EventTitleForm';
import { Head, Link, usePage } from '@inertiajs/react';
import { paymentStateLabels } from '../../../Domains/Payments/Services/paymentState';
import { AppShell } from '../../../Domains/Users/Components/AppShell';
import type { EventDTO, EventPresentationState, RsvpSummary, VisitSummary } from '../../../Types/EventDTO';
import type { SharedPageProps } from '../../../Types/PageProps';
import type { EventPaymentDTO } from '../../../Types/PaymentDTO';
import type { TeamDesignEditDTO } from '../../../Types/PublishDTO';
import '../../../../css/events.css';

interface ShowEventProps {
    event: EventDTO;
    payment: EventPaymentDTO;
    rsvpSummary: RsvpSummary;
    visits: VisitSummary;
    progress: InvitationProgress;
    teamEdit: TeamDesignEditDTO | null;
    canEditDetails?: boolean;
    canRename?: boolean;
    canDelete?: boolean;
}

const stateLabels: Record<EventPresentationState, string> = {
    draft: 'مسودة خاصة',
    preparing: 'قيد تجهيز النشر',
    ready: 'منشورة',
    expired: 'منتهية',
};

function formatDate(value: string, timezone: string): string {
    return new Intl.DateTimeFormat('ar-LY', { dateStyle: 'full', timeStyle: 'short', timeZone: timezone }).format(new Date(value));
}

function teamEditMessage(edit: TeamDesignEditDTO, event: EventDTO): string {
    const edited = `عدّل فريق ميثاق تصميم دعوتك في ${formatDate(edit.editedAt, event.timezone)}.`;
    if (edit.inPublishedVersion) return edit.refreshedAt ? `${edited} وتحدّثت الدعوة المنشورة بهذا التعديل في ${formatDate(edit.refreshedAt, event.timezone)}.` : `${edited} يظهر هذا التعديل في دعوتك المنشورة.`;
    return event.status === 'draft' ? `${edited} يظهر التعديل في الدعوة عند نشرها.` : `${edited} لم يصل هذا التعديل إلى ضيوفك بعد.`;
}

export default function ShowEvent({ event, payment, rsvpSummary, visits, progress, teamEdit, canEditDetails = false, canRename = false, canDelete = false }: ShowEventProps) {
    const isPublished = event.status === 'published';
    const showDetailsSection = canEditDetails || canRename || isPublished;
    const { flash } = usePage<SharedPageProps>().props;

    return <AppShell eyebrow={event.categoryLabel} title={event.title}>
        <Head title={event.title} />
        {flash.status === 'event-published' && <aside className="event-success" role="status"><strong>نُشرت دعوتك</strong><span>الرابط متاح الآن لضيوفك.</span></aside>}
        {flash.status === 'event-created' && <aside className="event-success" role="status"><strong>تم إنشاء المناسبة</strong><span>حُفظت كمسودة خاصة بك وأصبح رابطها محجوزاً.</span></aside>}
        <InvitationProgressPanel progress={progress} timezone={event.timezone} />
        {teamEdit && <aside className="event-success" role="note"><strong>تعديل من فريق ميثاق</strong><span>{teamEditMessage(teamEdit, event)}</span></aside>}
        <section className="event-overview">
            <div className="event-overview-preview">{event.template ? <Thumbnail src={event.template.thumbnailUrl} avif={event.template.thumbnailAvifUrl} webp={event.template.thumbnailWebpUrl} alt={`معاينة قالب ${event.template.name}`} width={540} height={960} /> : <div className="event-card-blank" aria-hidden="true">م</div>}</div>
            <div className="event-overview-copy"><span className={`event-state is-${event.presentationState}`}>{stateLabels[event.presentationState]}</span><dl><div><dt>الموعد</dt><dd>{event.event_date_label}</dd></div><div><dt>انتهاء الرابط</dt><dd>{event.expiry_label}</dd></div><div><dt>الرابط المحجوز</dt><dd dir="ltr">{isPublished ? <a href={event.invitationUrl} target="_blank" rel="noreferrer">{event.invitationUrl}</a> : event.invitationUrl}{event.status === 'draft' && <small className="event-field-note" dir="rtl">الدعوة لم تُنشر بعد. تُفتح للضيوف بعد نشرها.</small>}</dd></div><div><dt>بداية التصميم</dt><dd>{event.template?.name ?? 'بطاقة فارغة'}</dd></div></dl><aside className="event-next-step"><strong>{progress.title}</strong><p>{progress.detail}</p></aside><div className="event-overview-actions">{event.designLocked ? <Link className="account-primary" href="/app/support">طلب تعديل التصميم</Link> : <Link className="account-primary" href={`/app/events/${event.id}/editor`}>تخصيص البطاقة</Link>}<Link className="account-secondary" href="/app">الرجوع إلى المناسبات</Link></div><section className="event-presentation-callout" aria-labelledby="presentation-callout-title"><div><span>02 · تجربة الضيف</span><h2 id="presentation-callout-title">الظرف والافتتاح</h2><p>اختاري شكل الظرف، الخلفية المحيطة بالبطاقة، الحركة والصوت، ثم شاهدي النتيجة كما يراها الضيف.</p></div><ul><li>ظرف وختم قابلان للتخصيص</li><li>خلفية اختيارية مستقلة عن البطاقة</li><li>حركة وصوت للّحظة الأولى</li></ul><Link href={`/app/events/${event.id}/presentation`}>جهّزي تجربة الدعوة ←</Link></section><section className="event-payment-callout" aria-labelledby="payment-callout-title"><div><span>03 · الدفع</span><h2 id="payment-callout-title">{paymentStateLabels[payment.state]}</h2><p>{payment.state === 'paid' ? 'اعتُمد الدفع لهذه المناسبة.' : payment.state === 'pending_review' ? 'نراجع القسيمة بعد التأكد من وصول المبلغ.' : `حوّلي ${payment.priceLabel ?? 'المبلغ'} بالتحويل البنكي، ثم ارفعي صورة القسيمة.`}</p></div><Link href={`/app/events/${event.id}/payment`}>{payment.canSubmit ? 'الدفع ورفع القسيمة ←' : 'تفاصيل الدفع ←'}</Link></section><section className="event-payment-callout" aria-labelledby="rsvp-callout-title"><div><span>04 · الردود</span><h2 id="rsvp-callout-title">{rsvpSummary.responses === 0 ? (event.rsvpOpen ? 'لا توجد ردود بعد' : 'تأكيد الحضور ملغى') : `${rsvpSummary.headcount} ${rsvpSummary.headcount === 1 ? 'شخص' : 'أشخاص'} سيحضرون`}</h2><p>{rsvpSummary.responses === 0 ? (event.rsvpOpen ? 'تظهر هنا ردود ضيوفك بعد نشر الدعوة.' : 'لا يظهر النموذج للضيوف. يمكن تفعيله من صفحة الردود.') : `${rsvpSummary.responses} ${rsvpSummary.responses === 1 ? 'رد' : 'ردود'}، منها ${rsvpSummary.declined} اعتذار.`}</p></div><Link href={`/app/events/${event.id}/rsvps`}>ردود الضيوف ←</Link></section><section className="event-payment-callout" aria-labelledby="visits-callout-title"><div><span>05 · الزيارات</span><h2 id="visits-callout-title">{visits.views === 0 ? 'لم تُفتح الدعوة بعد' : `${visits.visitors} ${visits.visitors === 1 ? 'زائر' : 'زوار'} · ${visits.views} ${visits.views === 1 ? 'فتحة' : 'فتحات'}`}</h2><p>{visits.views === 0 ? 'تظهر هنا أعداد من فتحوا رابط دعوتك بعد نشرها.' : `${visits.last7Views} فتحة في آخر 7 أيام. الزوار يُحسبون لكل يوم، فمن زار في يومين يُحسب مرتين، ولا نخزّن أي بيانات تعرّف بالزائر.`}</p></div></section>{showDetailsSection && <section className="event-payment-callout" aria-labelledby="details-callout-title"><div className="w-full"><span>06 · التفاصيل</span><h2 id="details-callout-title">تفاصيل الدعوة</h2>{canEditDetails && <EventDetailsForm eventId={event.id} title={event.title} eventDate={event.eventDate} timezone={event.timezone} published={isPublished} />}{!canEditDetails && canRename && <EventTitleForm eventId={event.id} title={event.title} />}{isPublished && <p className="mt-3">لتغيير تاريخ حدث منشور، تواصل معنا عبر <Link href="/app/support">الدعم</Link>.</p>}</div></section>}{canDelete && <section className="event-payment-callout" aria-labelledby="delete-callout-title"><div className="w-full"><span>07 · الحذف</span><h2 id="delete-callout-title">حذف المناسبة</h2><DeleteEventPanel eventId={event.id} eventTitle={event.title} /></div></section>}</div>
        </section>
    </AppShell>;
}
