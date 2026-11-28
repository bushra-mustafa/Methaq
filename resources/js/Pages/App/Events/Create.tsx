import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent, MouseEvent } from 'react';
import { AppShell } from '../../../Domains/Users/Components/AppShell';
import type { EventTemplateOption, SelectOption } from '../../../Types/EventDTO';
import type { HomeFreeOfferDTO } from '../../../Types/FreeOffer';
import type { EventCategory } from '../../../Types/Library';
import '../../../../css/events.css';

const TITLE_MAX_LENGTH = 200;

const FIELD_IDS: Record<string, string> = {
    title: 'field-title',
    category: 'field-event-category',
    template_id: 'field-template',
    event_date: 'field-event-date',
};

interface CreateEventProps {
    templates: EventTemplateOption[];
    categories: SelectOption<EventCategory>[];
    timezone: string;
    selectedTemplateSlug: string | null;
    graceDays: number;
    blankCard: { available: boolean; priceLabel: string | null };
    freeOffer: HomeFreeOfferDTO | null;
}

interface CreateEventForm {
    title: string;
    category: EventCategory;
    template_id: string | null;
    event_date: string;
    timezone: string;
}

function graceLabel(days: number): string {
    if (days === 0) return 'في نهاية يوم المناسبة';
    if (days === 1) return 'بعد يوم من المناسبة';
    if (days === 2) return 'بعد يومين من المناسبة';
    return `بعد ${days} أيام من المناسبة`;
}

function fieldRank(key: string): number {
    const rank = Object.keys(FIELD_IDS).indexOf(key);

    return rank === -1 ? Object.keys(FIELD_IDS).length : rank;
}

function focusField(key: string): void {
    const element = document.getElementById(FIELD_IDS[key] ?? '');

    if (!element) return;

    element.focus();
    element.scrollIntoView({ block: 'center' });
}

export default function CreateEvent({ templates, categories, timezone, selectedTemplateSlug, graceDays, blankCard, freeOffer }: CreateEventProps) {
    const initialTemplate = templates.find((template) => template.slug === selectedTemplateSlug) ?? null;
    const form = useForm<CreateEventForm>({
        title: '',
        category: initialTemplate?.category ?? 'wedding',
        template_id: initialTemplate?.id ?? null,
        event_date: '',
        timezone,
    });

    const errorItems = Object.entries(form.errors)
        .flatMap(([key, message]) => (message ? [{ key, message }] : []))
        .sort((first, second) => fieldRank(first.key) - fieldRank(second.key));

    function selectTemplate(template: EventTemplateOption | null): void {
        form.setData('template_id', template?.id ?? null);
        if (template) {
            form.setData('category', template.category);
            form.clearErrors('category');
        }
        form.clearErrors('template_id');
    }

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        form.post('/app/events', {
            preserveScroll: true,
            onError: (errors) => {
                const firstKey = Object.keys(errors).sort((first, second) => fieldRank(first) - fieldRank(second))[0];

                if (firstKey) focusField(firstKey);
            },
        });
    }

    function focusFromSummary(event: MouseEvent<HTMLAnchorElement>, key: string): void {
        event.preventDefault();
        focusField(key);
    }

    return <AppShell eyebrow="مناسبة جديدة" title="اختاري البداية وأضيفي الموعد">
        <Head title="إنشاء مناسبة" />
        <form className="event-create-form" onSubmit={submit} noValidate>
            {freeOffer && <aside className="event-success" role="note"><strong>{freeOffer.title}</strong><span>بقي {freeOffer.spotsLeft} من {freeOffer.spotsTotal} مقاعد. أنشئي مسودتك ثم فعّلي العرض من صفحة الدفع.</span></aside>}
            <section className="event-form-section" aria-labelledby="event-basics-title"><header><span>01</span><div><h2 id="event-basics-title">بيانات المناسبة</h2><p>هذه البيانات تظهر في لوحتك، ويمكن تعديل محتوى البطاقة لاحقاً.</p></div></header><div className="event-fields-grid">
                <label className="account-field" htmlFor="field-title"><span>عنوان المناسبة</span><input id="field-title" name="title" type="text" value={form.data.title} onChange={(event) => { form.setData('title', event.target.value); form.clearErrors('title'); }} placeholder="مثلاً: عرس محمد وأسماء" maxLength={TITLE_MAX_LENGTH} required autoFocus aria-invalid={Boolean(form.errors.title)} aria-describedby={form.errors.title ? 'field-title-count field-title-error' : 'field-title-count'} /><small id="field-title-count" className="event-field-note">{form.data.title.length} / {TITLE_MAX_LENGTH} حرف</small>{form.errors.title && <small id="field-title-error" role="alert">{form.errors.title}</small>}</label>
                <label className="account-field" htmlFor="field-event-category"><span>نوع المناسبة</span><select id="field-event-category" name="category" value={form.data.category} onChange={(event) => { form.setData('category', event.target.value as EventCategory); form.clearErrors('category'); }} disabled={form.data.template_id !== null} aria-invalid={Boolean(form.errors.category)} aria-describedby={form.errors.category ? 'field-event-category-error' : undefined}>{categories.map((category) => <option key={category.value} value={category.value}>{category.label}</option>)}</select>{form.data.template_id && <small className="event-field-note">يتبع فئة القالب المختار.</small>}{form.errors.category && <small id="field-event-category-error" role="alert">{form.errors.category}</small>}</label>
                <label className="account-field" htmlFor="field-event-date"><span>موعد المناسبة</span><input id="field-event-date" name="event_date" type="datetime-local" dir="ltr" value={form.data.event_date} onChange={(event) => { form.setData('event_date', event.target.value); form.clearErrors('event_date'); }} required aria-invalid={Boolean(form.errors.event_date)} aria-describedby={form.errors.event_date ? 'field-event-date-error' : undefined} />{form.errors.event_date && <small id="field-event-date-error" role="alert">{form.errors.event_date}</small>}</label>
            </div></section>

            <section className="event-form-section" aria-labelledby="event-template-title"><header><span>02</span><div><h2 id="event-template-title">بداية التصميم</h2><p>اختيار القالب ينسخ التصميم إلى مناسبتك؛ ويمكن تركيب عناصر أخرى لاحقاً.</p></div></header><div id="field-template" className="event-template-picker" role="group" aria-labelledby="event-template-title" tabIndex={-1}>
                {blankCard.available && <button className={form.data.template_id === null ? 'is-selected' : ''} type="button" onClick={() => selectTemplate(null)}><span className="event-blank-preview">م</span><strong>بطاقة فارغة</strong><small>ابدئي من لوحة نظيفة · {blankCard.priceLabel}</small></button>}
                {templates.map((template) => <button className={form.data.template_id === template.id ? 'is-selected' : ''} type="button" key={template.id} onClick={() => selectTemplate(template)}><img src={template.thumbnailUrl} alt="" /><strong>{template.name}</strong><small>{categories.find((category) => category.value === template.category)?.label} · {template.priceLabel}</small></button>)}
            </div>{form.errors.template_id && <p id="field-template-error" className="account-error" role="alert">{form.errors.template_id}</p>}</section>

            {errorItems.length > 0 && <div className="account-error" role="alert">
                <p>يُرجى تصحيح البيانات التالية:</p>
                <ul>{errorItems.map(({ key, message }) => <li key={key}>{FIELD_IDS[key] ? <a href={`#${FIELD_IDS[key]}`} onClick={(event) => focusFromSummary(event, key)}>{message}</a> : message}</li>)}</ul>
            </div>}
            <footer className="event-form-actions"><Link href="/app">إلغاء</Link><div><p>يُحجز رابط فريد، ويُغلق رابط الدعوة تلقائياً {graceLabel(graceDays)} بتوقيت ليبيا.</p><button className="account-primary" type="submit" disabled={form.processing} aria-busy={form.processing}>{form.processing ? 'جاري إنشاء المناسبة…' : 'إنشاء المسودة'}</button></div></footer>
        </form>
    </AppShell>;
}
