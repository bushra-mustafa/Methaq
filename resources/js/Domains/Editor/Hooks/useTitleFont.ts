import { useEffect } from 'react';
import type { CSSProperties } from 'react';
import type { EditorAsset } from '../../../Types/Editor';
import type { AssetReference } from '../../../Types/Layer';
import { loadFontAsset } from '../Services/fontLoader';

/** Loads the chosen title font and returns its style; undefined keeps the scene's own font. */
export function useTitleFont(reference: AssetReference | undefined, assets: EditorAsset[]): CSSProperties | undefined {
    const font = reference ? assets.find((asset) => asset.type === 'font' && asset.id === reference.assetId) : undefined;
    useEffect(() => {
        if (!font) return;
        const abort = new AbortController();
        void loadFontAsset(font, abort.signal).catch(() => undefined);
        return () => abort.abort();
    }, [font]);

    return font?.fontFamily ? { fontFamily: `"${font.fontFamily}", 'Invitation Amiri', serif` } : undefined;
}
