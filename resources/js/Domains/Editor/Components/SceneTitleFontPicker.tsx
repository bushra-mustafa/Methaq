import type { EditorAsset } from '../../../Types/Editor';
import type { AssetReference } from '../../../Types/Layer';
import { useTitleFont } from '../Hooks/useTitleFont';

interface Props { assets: EditorAsset[]; value: AssetReference | undefined; sample: string; onChange: (font: AssetReference | undefined) => void }

export function SceneTitleFontPicker({ assets, value, sample, onChange }: Props) {
    const fonts = assets.filter((asset) => asset.type === 'font' && asset.fontFamily && asset.fontUrl);
    const style = useTitleFont(value, assets);
    return <fieldset className="scene-effects-panel"><legend>خط العنوان</legend><div>
        <label>الخط<select value={value?.assetId ?? ''} onChange={(event) => {
            const font = fonts.find((asset) => asset.id === event.target.value);
            onChange(font ? { assetId: font.id, version: font.version } : undefined);
        }}><option value="">الخط الافتراضي</option>{fonts.map((font) => <option key={font.id} value={font.id}>{font.name}</option>)}</select></label>
        <p className="scene-title-font-sample" style={style} dir="auto">{sample}</p>
        <small>يظهر على شاشة الدعوة قبل فتحها. الخطوط الإنجليزية تغيّر الحروف الإنجليزية فقط.</small>
    </div></fieldset>;
}
