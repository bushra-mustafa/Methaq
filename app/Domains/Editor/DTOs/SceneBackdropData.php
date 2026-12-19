<?php

declare(strict_types=1);

namespace App\Domains\Editor\DTOs;

use InvalidArgumentException;

/** The scene around the card: a closed preset list, or `custom` with one plain colour independent of the card palette. */
final readonly class SceneBackdropData
{
    public const CUSTOM = 'custom';

    /** @var list<string> */
    private const PRESETS = ['inherit', 'burgundy-nebula', 'blush-cloud', 'midnight-gold', 'emerald-silk', 'henna-noir', self::CUSTOM];

    public function __construct(public string $preset, public ?string $color = null)
    {
        if (! in_array($preset, self::PRESETS, true)) {
            throw new InvalidArgumentException('Unsupported scene backdrop.');
        }
        if ($preset === self::CUSTOM && ($color === null || preg_match('/^#[0-9a-f]{6}$/', $color) !== 1)) {
            throw new InvalidArgumentException('A custom scene backdrop needs a lowercase #rrggbb colour.');
        }
        if ($preset !== self::CUSTOM && $color !== null) {
            throw new InvalidArgumentException('Only a custom scene backdrop has a colour.');
        }
    }

    /** A plain colour or the card's own background never moves; every other preset is an animated or decorative backdrop. */
    public function isStatic(): bool
    {
        return $this->preset === 'inherit' || $this->preset === self::CUSTOM;
    }

    /** @return array{preset: string, color?: string} */
    public function toArray(): array
    {
        return ['preset' => $this->preset, ...($this->color === null ? [] : ['color' => $this->color])];
    }
}
