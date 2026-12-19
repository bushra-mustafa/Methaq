import type { AssetReference } from './Layer';
import type { ColorValue, HexColor } from './Palette';

export type MotionPolicy = 'system' | 'reduced' | 'off';
export type EnvelopePresetId = 'classic-fold';
export type EffectId = 'sparkle' | 'smoke';
/** `custom` is one plain colour chosen by the designer, independent of the card palette. */
export type SceneBackdropPreset = 'inherit' | 'burgundy-nebula' | 'blush-cloud' | 'midnight-gold' | 'emerald-silk' | 'henna-noir' | 'custom';

export const ENVELOPE_STYLES = ['classic', 'luxury', 'minimal', 'rounded', 'gatefold', 'portrait', 'wallet', 'scalloped', 'wedding-relief', 'graduation'] as const;
export const SEAL_STYLES = ['wax', 'wax-oval', 'wax-heart', 'wax-square', 'wax-flower', 'medallion', 'medallion-octagon', 'embossed', 'methaq', 'none'] as const;

export interface EnvelopeAppearance {
    style: (typeof ENVELOPE_STYLES)[number];
    sealStyle: (typeof SEAL_STYLES)[number];
    sealX: number;
    sealY: number;
    sealSize: number;
}

export interface EnvelopeConfig {
    appearance?: EnvelopeAppearance;
    presetId: EnvelopePresetId;
    presetVersion: 1;
    paperColor: ColorValue;
    liningColor: ColorValue;
    sealColor: ColorValue;
    monogram: string;
}

export type OpeningConfig =
    | { type: 'direct'; durationMs: 0 }
    | { type: 'fade'; durationMs: number }
    | { type: 'envelope'; durationMs: number; envelope: EnvelopeConfig };

export interface EffectConfig {
    effectId: EffectId;
    effectVersion: 1;
    enabled: boolean;
    color: ColorValue;
    intensity: number;
    speed: number;
}

export interface AudioConfig {
    enabled: boolean;
    asset: AssetReference | null;
    volume: number;
}

export interface InvitationCover {
    heading: string;
    names: string;
    dateLabel: string;
    message: string;
    language: 'ar' | 'en' | 'mixed';
    decoration: 'none' | 'floral' | 'halo';
    animateText: boolean;
}

export type SceneBackdrop = { preset: Exclude<SceneBackdropPreset, 'custom'> } | { preset: 'custom'; color: HexColor };

export interface SceneConfig {
    cover?: InvitationCover;
    backdrop?: SceneBackdrop;
    /** Font of the title on the closed invitation; absent means the scene's own font. */
    titleFont?: AssetReference;
    sceneSchemaVersion: 1;
    opening: OpeningConfig;
    effects: EffectConfig[];
    audio: AudioConfig;
    motionPolicy: MotionPolicy;
}
