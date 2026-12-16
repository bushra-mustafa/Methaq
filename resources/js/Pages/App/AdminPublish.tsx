import { Head } from '@inertiajs/react';
import { LoadingState } from '../../Components/Loading/Spinner';
import { BackLink } from '../../Domains/Editor/Components/BackLink';
import { usePresentationCard } from '../../Domains/Editor/Hooks/usePresentationCard';
import { parseDesignDocument } from '../../Domains/Editor/Services/DesignDocumentSerializer';
import { AdministratorPublishPanel } from '../../Domains/Events/Components/AdministratorPublishPanel';
import type { DesignDocument } from '../../Types/DesignDocument';
import type { EditorAsset } from '../../Types/Editor';
import type { EventDTO } from '../../Types/EventDTO';
import type { AdministratorPublishStateDTO, StudioOwnerDTO } from '../../Types/PublishDTO';
import '../../../css/editor.css';
import '../../../css/presentation.css';

interface Props { event: EventDTO; owner: StudioOwnerDTO; document: unknown; revision: number; assets: EditorAsset[]; publish: AdministratorPublishStateDTO }

function PublishWorkspace({ event, owner, revision, assets, document, publish }: Omit<Props, 'document'> & { document: DesignDocument }) {
    const card = usePresentationCard(document, assets);
    const cardUrl = card.ready && !card.error ? card.cardUrl : null;

    return <main className="presentation-page" dir="rtl">
        <Head title={`نشر · ${event.title}`} />
        <header className="presentation-topbar">
            <BackLink href="/admin/events">→ الرجوع إلى المناسبات</BackLink>
            <img src="/brand/logos/methaq-horizontal-compact-flat.svg" alt="ميثاق" />
            <span />
        </header>
        <div className="presentation-content">
            <header className="presentation-heading"><div><p>{event.categoryLabel} · {event.template?.name ?? 'بطاقة فارغة'}</p><h1>{event.title}</h1><p>{owner.name} · <bdi dir="ltr">{owner.email}</bdi></p><p>{event.event_date_label}</p></div></header>
            <div className="admin-publish-layout">
                <section aria-label="البطاقة">
                    {cardUrl ? <img src={cardUrl} alt={`بطاقة ${event.title}`} /> : card.error ? <div className="presentation-loading" role="alert">{card.error}</div> : <LoadingState message="نجهّز البطاقة…" />}
                </section>
                <AdministratorPublishPanel eventId={event.id} publish={publish} cardUrl={cardUrl} revision={revision} expiryLabel={event.expiry_label} />
            </div>
        </div>
        <div className="presentation-render-source" ref={card.host} aria-hidden="true" inert />
    </main>;
}

export default function AdminPublish(props: Props) {
    let document: DesignDocument;
    try {
        document = parseDesignDocument(props.document);
    } catch {
        return <main className="editor-contract-error" dir="rtl"><Head title="تعذّر عرض المسودة" /><h1>تعذّر تحميل التصميم</h1><p>بيانات هذه المسودة تحتاج مراجعة قبل النشر.</p><BackLink href="/admin/events">الرجوع إلى المناسبات</BackLink></main>;
    }

    return <PublishWorkspace {...props} document={document} />;
}
