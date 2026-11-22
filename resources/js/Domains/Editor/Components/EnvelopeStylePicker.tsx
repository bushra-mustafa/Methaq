import type { Palette } from '../../../Types/Palette';
import type { EnvelopeAppearance, EnvelopeConfig } from '../../../Types/SceneConfig';
import { applyEnvelopeStyle, DEFAULT_ENVELOPE_APPEARANCE, envelopeColors } from '../Services/scenePresentation';
import { InvitationEnvelope } from './InvitationEnvelope';

const styles: Array<{ id: EnvelopeAppearance['style']; name: string; detail: string }> = [
    { id: 'wedding-relief', name: 'زفاف بارز', detail: 'زخارف نباتية بارزة وطية منحنية' },
    { id: 'graduation', name: 'تخرّج', detail: 'ظرف عاجي بختم أكاديمي ونقش غار هادئ' },
    { id: 'classic', name: 'كلاسيكي', detail: 'طية مثلثة تقليدية' },
    { id: 'luxury', name: 'إطار ذهبي', detail: 'لمعة ناعمة وحواف ذهبية' },
    { id: 'minimal', name: 'بسيط', detail: 'طية قصيرة بخطوط هادئة' },
    { id: 'rounded', name: 'طية مقوّسة', detail: 'غطاء مستدير وناعم' },
    { id: 'gatefold', name: 'بابين', detail: 'يفتح من المنتصف للجانبين' },
    { id: 'portrait', name: 'ظرف طولي', detail: 'قَصّة طويلة وغطاء علوي' },
    { id: 'wallet', name: 'محفظة جانبية', detail: 'غطاء يفتح من الجانب' },
    { id: 'scalloped', name: 'حافة متموّجة', detail: 'طية مزخرفة بانحناءات ناعمة' },
];

interface Props { cardUrl?: string; active: boolean; envelope: EnvelopeConfig; palette: Palette; onChange: (style: EnvelopeAppearance['style']) => void }

export function EnvelopeStylePicker({ envelope, palette, onChange, active, cardUrl }: Props) {
    const appearance = envelope.appearance ?? DEFAULT_ENVELOPE_APPEARANCE;
    const selected = styles.find((style) => style.id === appearance.style);
    const colors = envelopeColors(envelope, palette);
    const letter = cardUrl ? <img src={cardUrl} alt="" /> : undefined;
    return <fieldset className="envelope-style-picker">
        <legend>اختاري شكل الظرف</legend>
        {active && <div className="envelope-selected-preview" role="img" aria-label={`معاينة الظرف المختار: ${selected?.name}`}>
            <InvitationEnvelope colors={colors} appearance={appearance} letter={letter} />
            <span>{selected?.name} · بألوان دعوتك</span>
        </div>}
        <div className="envelope-style-grid">
            {styles.map((style) => <label key={style.id} className={`envelope-style-option ${active && style.id === appearance.style ? 'is-selected' : ''}`}>
                <input type="radio" name="envelope-style" value={style.id} checked={active && style.id === appearance.style} onChange={() => onChange(style.id)} />
                <span className="envelope-style-thumbnail" aria-hidden="true"><InvitationEnvelope colors={envelopeColors(applyEnvelopeStyle(envelope, style.id), palette)} appearance={applyEnvelopeStyle(envelope, style.id).appearance} letter={letter} /></span>
                <span className="envelope-style-name">{style.name}<span aria-hidden="true">{active && style.id === appearance.style ? '✓' : ''}</span></span>
                <small>{style.detail}</small>
            </label>)}
        </div>
        <p>{active ? 'الأشكال الجديدة تبدأ بألوان مقترحة تقدري تغيّريها، وبقية الأشكال تحافظ على ألوانك وختمك. اختاري شكلاً ثم «معاينة كضيف» لتجربة فتحه.' : 'اختيار أي نموذج يفعّل فتح الدعوة بظرف.'}</p>
    </fieldset>;
}
