import type { EventCategory } from './Library';

export type EventStatus = 'draft' | 'published' | 'expired';
export type EventPresentationState = 'draft' | 'preparing' | 'ready' | 'expired';

export interface EventTemplateDTO {
    id: string;
    slug: string;
    name: string;
    thumbnailUrl: string;
    thumbnailWebpUrl: string | null;
    thumbnailAvifUrl: string | null;
}

export interface EventDTO {
    id: string;
    title: string;
    category: EventCategory;
    categoryLabel: string;
    subdomain: string;
    eventDate: string;
    timezone: string;
    expiresAt: string;
    status: EventStatus;
    isPaid: boolean;
    presentationState: EventPresentationState;
    template: EventTemplateDTO | null;
    designRevision: number;
    invitationUrl: string;
    /** True once the invitation has been published: the owner no longer edits the design, only the Methaq team does. */
    designLocked: boolean;
    /** Event date in the invitation timezone, e.g. «الأحد 20 ديسمبر 2026، 8:00 مساءً (بتوقيت ليبيا)». */
    event_date_label: string;
    /** Last day the link works, e.g. «نهاية يوم الثلاثاء 22 ديسمبر». */
    expiry_label: string;
    /** False once the owner has turned guest replies off. */
    rsvpOpen: boolean;
}

export interface EventTemplateOption {
    id: string;
    slug: string;
    name: string;
    category: EventCategory;
    thumbnailUrl: string;
    priceLabel: string;
}

export interface SelectOption<TValue extends string> {
    value: TValue;
    label: string;
}

export interface VisitSummary {
    views: number;
    visitors: number;
    last7Views: number;
    last7Visitors: number;
}

export interface RsvpSummary {
    responses: number;
    attending: number;
    companions: number;
    headcount: number;
    declined: number;
    maybe: number;
}

export type RsvpStatus = 'attending' | 'declined' | 'maybe';

export interface RsvpRow {
    id: string;
    guestName: string;
    guestPhone: string | null;
    status: RsvpStatus;
    companions: number;
    notes: string | null;
    submittedAt: string | null;
}
