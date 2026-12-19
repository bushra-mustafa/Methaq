import assert from 'node:assert/strict';
import { test } from 'node:test';
import { SECTION_LIMIT, templateCountLabel, templateSections } from '../../resources/js/Domains/Editor/Services/templateSections.ts';
import type { CategoryFilter, EventCategory, LibraryTemplate } from '../../resources/js/Types/Library.ts';

const categories: CategoryFilter[] = [
    { value: 'wedding', label: 'زفاف' },
    { value: 'henna', label: 'حنّة' },
    { value: 'graduation', label: 'تخرج' },
];

function template(id: string, category: EventCategory): LibraryTemplate {
    return { id, slug: id, name: id, category, thumbnailUrl: '', thumbnailWebpUrl: null, thumbnailAvifUrl: null, isPriced: true, priceLabel: null, palette: {}, isActive: true, isFeatured: false, assets: [] };
}

test('templates are grouped in the filter order, keep the library order and skip empty occasions', () => {
    const sections = templateSections([template('g1', 'graduation'), template('w1', 'wedding'), template('g2', 'graduation')], categories);

    assert.deepEqual(sections.map((section) => [section.category.value, section.templates.map(({ id }) => id)]), [['wedding', ['w1']], ['graduation', ['g1', 'g2']]]);
});

test('a long occasion shows one row and reports its full count', () => {
    const [section] = templateSections(Array.from({ length: SECTION_LIMIT + 2 }, (_, index) => template(`g${index}`, 'graduation')), categories);

    assert.equal(section?.templates.length, SECTION_LIMIT);
    assert.equal(section?.total, SECTION_LIMIT + 2);
});

test('template counts follow Arabic number agreement', () => {
    assert.deepEqual([1, 2, 6, 18, 100, 103].map(templateCountLabel), ['قالب واحد', 'قالبان', '6 قوالب', '18 قالباً', '100 قالب', '103 قوالب']);
});
