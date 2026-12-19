import { Head, Link } from '@inertiajs/react';
import { LibraryCollectionCard } from '../../Domains/Editor/Components/LibraryCollectionCard';
import { LibraryTemplateCard } from '../../Domains/Editor/Components/LibraryTemplateCard';
import { templateCountLabel, templateSections } from '../../Domains/Editor/Services/templateSections';
import PublicLayout from '../../Layouts/PublicLayout';
import PageIntro from '../../Components/Public/PageIntro';
import PaperSurface from '../../Components/Public/Home/PaperSurface';
import Reveal from '../../Components/Public/Reveal';
import type { CategoryFilter, EventCategory, LibraryCollection, LibraryTemplate } from '../../Types/Library';
import '../../../css/library.css';

interface TemplatesProps {
    templates: LibraryTemplate[];
    collections: LibraryCollection[];
    categories: CategoryFilter[];
    selectedCategory: EventCategory | null;
}

function TemplateGrid({ templates }: { templates: LibraryTemplate[] }) {
    return <div className="library-template-grid">{templates.map((template, index) => <Reveal key={template.id} delay={(index % 4) * 80}><LibraryTemplateCard template={template} /></Reveal>)}</div>;
}

/** «الكل» shows one row per occasion; choosing an occasion shows all of its templates. */
export default function Templates({ templates, collections, categories, selectedCategory }: TemplatesProps) {
    const selectedLabel = categories.find((category) => category.value === selectedCategory)?.label;

    return <PublicLayout>
        <Head title="مكتبة القوالب" />
        <div className="library-page">
            <PageIntro title="اتجاهٌ تبدأ منه الدعوة، والتفاصيل لكِ" lead="اختاري طابعاً أولياً، ثم بدّلي الإطار والخط واللون والعناصر بحرية داخل المحرر." />
            <nav className="library-filters" aria-label="تصنيف القوالب"><Link className={selectedCategory === null ? 'is-selected' : ''} href="/templates">الكل</Link>{categories.map((category) => <Link key={category.value} className={selectedCategory === category.value ? 'is-selected' : ''} href={`/templates?category=${category.value}`}>{category.label}</Link>)}</nav>
            <section className="library-section" aria-labelledby="templates-title">
                <div className="library-section-heading"><h2 id="templates-title">{selectedLabel ? `قوالب ${selectedLabel}` : 'القوالب حسب المناسبة'}</h2>{templates.length > 0 && <p>{templateCountLabel(templates.length)}</p>}</div>
                {templates.length === 0 ? <p className="library-empty">لا توجد قوالب نشطة في هذا التصنيف حالياً.</p> : <PaperSurface>
                    {selectedCategory !== null ? <TemplateGrid templates={templates} /> : templateSections(templates, categories).map(({ category, templates: shown, total }) => <section key={category.value} className="library-occasion" aria-labelledby={`occasion-${category.value}`}>
                        <header className="library-occasion-heading">
                            <h3 id={`occasion-${category.value}`}>{category.label}</h3>
                            {total > shown.length && <Link href={`/templates?category=${category.value}`} aria-label={`عرض كل قوالب ${category.label}، ${templateCountLabel(total)}`}>عرض الكل ({total}) ←</Link>}
                        </header>
                        <TemplateGrid templates={shown} />
                    </section>)}
                </PaperSurface>}
            </section>
            <section className="library-section library-collections" aria-labelledby="collections-title"><div className="library-section-heading"><h2 id="collections-title">مجموعات العناصر</h2><p>يمكن إضافة المجموعة كاملة، ثم تعديل كل عنصر بمفرده.</p></div><div className="library-collection-grid">{collections.map((collection, index) => <Reveal key={collection.id} delay={(index % 3) * 100}><LibraryCollectionCard collection={collection} /></Reveal>)}</div></section>
            <aside className="library-footer"><img src="/brand/logos/methaq-symbol-small-flat.svg" alt="" /><p>هذه معاينات منخفضة التفاصيل. الأصول الأصلية تبقى داخل التخزين الخاص وتفتح للمحرر حسب الصلاحية.</p></aside>
        </div>
    </PublicLayout>;
}
