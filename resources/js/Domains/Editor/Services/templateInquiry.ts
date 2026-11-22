export function templateInquiryUrl(phone: string | null | undefined, templateName: string): string | null {
    const digits = phone?.replace(/\D/g, '');

    if (!digits || !/^\d{8,15}$/.test(digits)) {
        return null;
    }

    const message = `السلام عليكم، نبي قالب «${templateName}». ممكن تفيدوني بسعره؟`;

    return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}
