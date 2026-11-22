import { Link, usePage } from '@inertiajs/react';
import { trackEvent } from '../../Privacy/analytics';
import Thumbnail from '../../../Components/Thumbnail';
import { categoryLabels } from '../../../Types/Library';
import type { LibraryTemplate } from '../../../Types/Library';
import type { SharedPageProps } from '../../../Types/PageProps';
import { templateInquiryUrl } from '../Services/templateInquiry';

interface LibraryTemplateCardProps {
    template: LibraryTemplate;
}

export function LibraryTemplateCard({ template }: LibraryTemplateCardProps) {
    const { auth, whatsappInquiryPhone } = usePage<SharedPageProps>().props;
    const colors = [...new Set(Object.values(template.palette))].slice(0, 6);
    const fontNames = template.assets.filter((asset) => asset.type === 'font').map((asset) => asset.name);
    const startUrl = `/start/${encodeURIComponent(template.slug)}`;
    const inquiryUrl = templateInquiryUrl(whatsappInquiryPhone, template.name);

    return <article className="library-template-card">
        <div className="library-template-preview">
            <Thumbnail src={template.thumbnailUrl} avif={template.thumbnailAvifUrl} webp={template.thumbnailWebpUrl} alt={`معاينة قالب ${template.name}`} width={540} height={960} />
            <span>{categoryLabels[template.category]}</span>
        </div>
        <div className="library-template-copy">
            <h2>{template.name}</h2>
            <span className="library-price-status">{template.priceLabel ?? 'السعر غير محدد'}</span>
            <div className="library-swatches" aria-label="ألوان القالب">{colors.map((color) => <i key={color} style={{ backgroundColor: color }} title={color} />)}</div>
            <p>{fontNames.length > 0 ? `خطوط مقترحة: ${fontNames.join('، ')}` : 'يمكن تركيب خطوط وعناصر من المكتبة.'}</p>
            <div className="library-card-actions">
                {template.isPriced
                    ? <Link href={startUrl} onClick={() => trackEvent('template_start')}>{auth.user ? 'استخدمي هذا القالب' : 'أنشئي حساباً للتصميم'}</Link>
                    : <a href={inquiryUrl ?? '/contact'} target={inquiryUrl ? '_blank' : undefined} rel={inquiryUrl ? 'noopener noreferrer' : undefined} onClick={() => trackEvent('template_inquiry')}>{inquiryUrl ? 'استفسري عن السعر عبر واتساب' : 'استفسري عن السعر'}</a>}
                <span>{template.assets.length} عناصر مقترحة</span>
            </div>
        </div>
    </article>;
}
