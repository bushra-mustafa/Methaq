import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { LoadingState } from '../../Components/Loading/Spinner';
import { EventTitleForm } from '../../Components/Events/EventTitleForm';
import { RsvpAvailability } from '../../Domains/RSVP/Components/RsvpAvailability';
import { PublishReview } from './Events/PublishReview';
import { EventJourney } from '../../Domains/Events/Components/EventJourney';
import { PublishPanel } from '../../Domains/Events/Components/PublishPanel';
import { RefreshPublishedPanel } from '../../Domains/Events/Components/RefreshPublishedPanel';
import { InvitationPlayer } from '../../Domains/Editor/Components/InvitationPlayer';
import { InvitationPreview } from '../../Domains/Editor/Components/InvitationPreview';
import { ScenePanel } from '../../Domains/Editor/Components/ScenePanel';
import { useAutosave } from '../../Domains/Editor/Hooks/useAutosave';
import { useHistory } from '../../Domains/Editor/Hooks/useHistory';
import { usePresentationCard } from '../../Domains/Editor/Hooks/usePresentationCard';
import { parseDesignDocument } from '../../Domains/Editor/Services/DesignDocumentSerializer';
import type { DesignDocument } from '../../Types/DesignDocument';
import type { Layer } from '../../Types/Layer';
import type { EditorAsset } from '../../Types/Editor';
import type { EventDTO } from '../../Types/EventDTO';
import type { PublishedRefreshStateDTO, PublishStateDTO, StudioOwnerDTO } from '../../Types/PublishDTO';
import '../../../css/editor.css';
import '../../../css/presentation.css';

/** The owner's step carries `publish`; the administrator's event studio carries `mode`, `owner` and `refresh`. */
interface Props { event: EventDTO; document: unknown; revision: number; assets: EditorAsset[]; publish?: PublishStateDTO; preparedCopyStale?: boolean; rsvpIncluded?: boolean; mode?: 'event-studio'; owner?: StudioOwnerDTO; refresh?: PublishedRefreshStateDTO }

function PresentationWorkspace({ event, document, revision, assets, publish, preparedCopyStale = false, rsvpIncluded = false, mode, owner, refresh }: Omit<Props, 'document'> & { document: DesignDocument }) {
    const studio = mode === 'event-studio';
    const base = studio ? `/app/studio/events/${event.id}` : `/app/events/${event.id}`;
    const history = useHistory(document);
    const autosave = useAutosave(`${base}/design`, history.value, revision);
    const card = usePresentationCard(history.value, assets);
    const [fullPreview, setFullPreview] = useState(false);
    const [detailsConfirmed, setDetailsConfirmed] = useState(false);
    const sceneKey = JSON.stringify({ scene: history.value.scene, palette: history.value.palette });
    const useServerVersion = (): void => {
        const snapshot = autosave.takeServerVersion();
        if (snapshot) history.reset(snapshot.document);
    };
    const canPreview = card.ready && !card.error && card.cardUrl !== null;
    const reviewTexts = history.value.canvas.layers.flatMap((layer: Layer) => layer.type === 'text' && layer.visible && layer.content.trim() !== '' ? [{ id: layer.id, content: layer.content }] : []);
    return <main className="presentation-page" dir="rtl">
        <Head title={`الظرف والفتح · ${event.title}`} />
        <header className="presentation-topbar">
            <Link href={studio ? base : `${base}/editor`} onBefore={() => !autosave.hasUnsavedChanges} aria-disabled={autosave.hasUnsavedChanges} title={autosave.hasUnsavedChanges ? 'انتظري اكتمال الحفظ قبل الرجوع' : 'الرجوع إلى محرر البطاقة'}>→ الرجوع للبطاقة</Link>
            <img src="/brand/logos/methaq-horizontal-compact-flat.svg" alt="ميثاق" />
            <div className="presentation-topbar-actions"><span className={`is-${autosave.status}`} role="status">{autosave.message}</span><button type="button" onClick={history.undo} disabled={!history.canUndo}>تراجع</button><button type="button" onClick={history.redo} disabled={!history.canRedo}>إعادة</button></div>
        </header>
        {!studio && <EventJourney event={event} current="envelope" canLeave={!autosave.hasUnsavedChanges} />}
        <div className="presentation-content">
            {studio && owner && <p className="account-status" role="note">أنتِ تعدّلين ظرف مناسبة {owner.name} (<bdi dir="ltr">{owner.email}</bdi>). يُحفظ التعديل في مسودتها ويُسجَّل في سجل التدقيق.</p>}
            <header className="presentation-heading"><div><p>{event.title}</p><h1>قبل أن تبدأ الحكاية</h1><p>اختاري الظرف، ضعي ختمك، وجرّبي اللحظة الأولى لفتح الدعوة.</p>{!studio && <div className="mt-4"><EventTitleForm eventId={event.id} title={event.title} /></div>}</div><div className="presentation-preview-actions"><button type="button" disabled={!canPreview} onClick={() => setFullPreview(true)}>معاينة كاملة ↗</button></div></header>
            <div className="presentation-layout">
                <div className="presentation-settings">
                    <ScenePanel assets={assets} title={event.title} cardUrl={card.cardUrl ?? undefined} scene={history.value.scene} palette={history.value.palette} onChange={(scene) => history.commit((current) => ({ ...current, scene }))} onPreview={() => setFullPreview(true)} previewReady={canPreview} />
                </div>
                <aside className="presentation-live-preview" aria-label="معاينة مباشرة للظرف">
                    <div className="presentation-preview-heading"><strong>هكذا تبدأ دعوتك</strong><span>تتحدث المعاينة مع اختياراتك</span></div>
                    {canPreview && card.cardUrl ? <InvitationPlayer audioAllowed={!fullPreview} assets={assets} cardParts={card.parts} manageFocus={false} key={sceneKey} scene={history.value.scene} palette={history.value.palette} cardUrl={card.cardUrl} title={event.title} viewport="phone" /> : card.error ? <div className="presentation-loading" role="alert">{card.error}</div> : <LoadingState message="نجهّز معاينة بطاقتك…" />}
                </aside>
            </div>
            {!studio && rsvpIncluded && <RsvpAvailability eventId={event.id} open={event.rsvpOpen} />}
            {studio && refresh && <RefreshPublishedPanel eventId={event.id} refresh={refresh} cardUrl={card.cardUrl} revision={autosave.revision} saved={autosave.status === 'saved' && !autosave.hasUnsavedChanges} />}
            {!studio && publish && publish.state === 'ready' && <PublishReview title={event.title} eventDateLabel={event.event_date_label} expiryLabel={event.expiry_label} textLayers={reviewTexts} confirmed={detailsConfirmed} onConfirmedChange={setDetailsConfirmed} />}
            {!studio && publish && preparedCopyStale && <p className="presentation-publish-notice" role="note">تغيّر التصميم بعد تجهيز نسخة واتساب. النشر من الموقع يستخدم النسخة الحالية، وتُجهَّز النسخة من جديد عند الحاجة.</p>}
            {!studio && publish && <fieldset disabled={publish.state === 'ready' && !detailsConfirmed} style={{ border: 0, margin: 0, padding: 0, minWidth: 0 }}><PublishPanel eventId={event.id} publish={publish} cardUrl={card.cardUrl} revision={autosave.revision} saved={autosave.status === 'saved' && !autosave.hasUnsavedChanges} detailsConfirmed={detailsConfirmed} /></fieldset>}
            <div className={`presentation-save-status is-${autosave.status}`} aria-live="polite">
                <strong>{autosave.message}</strong>
                {autosave.hasUnsavedChanges && <p>انتظري اكتمال الحفظ قبل الرجوع إلى محرر البطاقة.</p>}
                {autosave.status === 'error' && <button type="button" onClick={autosave.retry}>إعادة محاولة الحفظ</button>}
                {autosave.status === 'offline' && <p>سنحاول حفظ تعديلاتك عند رجوع الاتصال. أبقي الصفحة مفتوحة.</p>}
                {autosave.status === 'conflict' && <><p>تغيّر التصميم في صفحة أخرى. اختاري النسخة التي تريدين الاحتفاظ بها.</p><button type="button" onClick={useServerVersion}>استخدام نسخة الخادم</button><button type="button" onClick={autosave.keepLocalVersion}>الاحتفاظ بتعديلاتي</button></>}
            </div>
        </div>
        <div className="presentation-render-source" ref={card.host} aria-hidden="true" inert />
        {fullPreview && canPreview && card.cardUrl && <InvitationPreview assets={assets} cardParts={card.parts} scene={history.value.scene} palette={history.value.palette} cardUrl={card.cardUrl} title={event.title} onClose={() => setFullPreview(false)} />}
    </main>;
}

export default function Presentation(props: Props) {
    try {
        return <PresentationWorkspace {...props} document={parseDesignDocument(props.document)} />;
    } catch {
        return <main className="editor-contract-error" dir="rtl"><Head title="تعذّر عرض الظرف" /><h1>تعذّر تحميل التصميم</h1><p>بيانات البطاقة تحتاج مراجعة قبل ضبط العرض.</p><Link href={props.mode === 'event-studio' ? '/admin/events' : `/app/events/${props.event.id}`}>الرجوع للمناسبة</Link></main>;
    }
}
