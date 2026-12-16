import type { EditorAsset } from '../../../Types/Editor';

/** Variable fonts need their weight range declared, or the browser fakes bold instead of using the axis. */
const variableFontSlugs = new Set(['font-reem-kufi', 'font-el-messiri']);

/**
 * `document.fonts.check` is true for a family nobody declared, so it cannot tell "loaded" from "missing";
 * look for a declared face of that family instead.
 */
function hasFontFace(family: string): boolean {
    for (const face of document.fonts) {
        if (face.family.replace(/^["']|["']$/g, '') === family) return true;
    }

    return false;
}

/** Declares one library font in the page, once. */
export async function loadFontAsset(asset: EditorAsset, signal: AbortSignal): Promise<void> {
    if (signal.aborted || !asset.fontFamily || !asset.fontUrl || hasFontFace(asset.fontFamily)) return;
    const face = new FontFace(asset.fontFamily, `url("${asset.fontUrl}")`, variableFontSlugs.has(asset.slug) ? { weight: '100 900' } : {});
    const loaded = await face.load();
    if (!signal.aborted) document.fonts.add(loaded);
}
