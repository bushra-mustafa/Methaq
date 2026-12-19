import type { CategoryFilter, LibraryTemplate } from '../../../Types/Library';

/** One desktop row of the library grid; the rest of an occasion opens from its own filter. */
export const SECTION_LIMIT = 4;

export interface TemplateSection {
    category: CategoryFilter;
    templates: LibraryTemplate[];
    total: number;
}

/** Groups the library by occasion, in the filter's order, keeping the administrator's order inside each and skipping empty occasions. */
export function templateSections(templates: LibraryTemplate[], categories: CategoryFilter[]): TemplateSection[] {
    return categories.flatMap((category) => {
        const matching = templates.filter((template) => template.category === category.value);

        return matching.length === 0 ? [] : [{ category, templates: matching.slice(0, SECTION_LIMIT), total: matching.length }];
    });
}

/** «قالب واحد»، «قالبان»، «6 قوالب»، «18 قالباً». */
export function templateCountLabel(count: number): string {
    if (count === 1) return 'قالب واحد';
    if (count === 2) return 'قالبان';
    const lastTwoDigits = count % 100;
    if (lastTwoDigits >= 3 && lastTwoDigits <= 10) return `${count} قوالب`;

    return lastTwoDigits >= 11 ? `${count} قالباً` : `${count} قالب`;
}
