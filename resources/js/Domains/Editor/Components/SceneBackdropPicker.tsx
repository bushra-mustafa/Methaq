import type { CSSProperties } from 'react';
import type { HexColor } from '../../../Types/Palette';
import type { SceneBackdrop, SceneBackdropPreset } from '../../../Types/SceneConfig';

interface BackdropOption { preset: Exclude<SceneBackdropPreset, 'custom'>; name: string; detail: string }

const OPTIONS: BackdropOption[] = [
    { preset: 'inherit', name: 'من ألوان البطاقة', detail: 'خلفية هادئة مرتبطة بلوحة البطاقة' },
    { preset: 'burgundy-nebula', name: 'وهج عنابي', detail: 'سحب ولمعة خلف بطاقة فاتحة' },
    { preset: 'blush-cloud', name: 'سحاب بودري', detail: 'وردي ناعم لحفلات هادئة' },
    { preset: 'midnight-gold', name: 'ليل ذهبي', detail: 'كحلي عميق بنجوم ذهبية' },
    { preset: 'emerald-silk', name: 'حرير زمردي', detail: 'أخضر داكن بلمعة ناعمة' },
    { preset: 'henna-noir', name: 'ليلة عنابية', detail: 'دخان عنابي متحرك وذرات ضوء ولمعات عند اللمس' },
];

/** The custom colour starts from the card background, so choosing it changes nothing until a colour is picked. */
interface Props { backdrop?: SceneBackdrop; cardBackground: HexColor; onChange: (backdrop: SceneBackdrop) => void }

export function SceneBackdropPicker({ backdrop, cardBackground, onChange }: Props) {
    const selected = backdrop?.preset ?? 'inherit';
    const customColor = backdrop?.preset === 'custom' ? backdrop.color : cardBackground;
    return <>
        <fieldset className="scene-backdrop-picker"><legend>خلفية حول البطاقة</legend>
        <p>تظهر خارج البطاقة فقط، ولا تغيّر لون أو عناصر البطاقة نفسها.</p>
        <div role="radiogroup" aria-label="اختيار خلفية المشهد">
            {OPTIONS.map((option) => <label key={option.preset} className={selected === option.preset ? 'is-selected' : ''}>
                <input type="radio" name="scene-backdrop" value={option.preset} checked={selected === option.preset} onChange={() => onChange({ preset: option.preset })} />
                <span className={`scene-backdrop-swatch is-${option.preset}`} aria-hidden="true" />
                <span><strong>{option.name}</strong><small>{option.detail}</small></span>
            </label>)}
            <label className={selected === 'custom' ? 'is-selected' : ''}>
                <input type="radio" name="scene-backdrop" value="custom" checked={selected === 'custom'} onChange={() => onChange({ preset: 'custom', color: customColor })} />
                <span className="scene-backdrop-swatch is-custom" style={{ '--scene-backdrop-custom': customColor } as CSSProperties} aria-hidden="true" />
                <span><strong>لون مخصص</strong><small>أي لون تختارينه، مستقل عن البطاقة</small></span>
            </label>
        </div>
        </fieldset>
        {selected === 'custom' && <label className="scene-color-control"><span>لون الخلفية</span><input type="color" value={customColor} onChange={(event) => onChange({ preset: 'custom', color: event.target.value.toLowerCase() as HexColor })} /></label>}
    </>;
}
