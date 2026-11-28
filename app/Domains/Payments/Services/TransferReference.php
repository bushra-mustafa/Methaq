<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Events\Models\Event;

/**
 * The reference an owner states with a bank transfer: «MQ-» and the event number, so the transfer
 * can be matched to the event in the bank statement. Comparison ignores case, spaces and dashes.
 */
final class TransferReference
{
    public const PREFIX = 'MQ-';

    public static function forEvent(Event $event): string
    {
        return self::PREFIX.str_pad((string) $event->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public static function matches(string $input, Event $event): bool
    {
        return self::normalise($input) === self::normalise(self::forEvent($event));
    }

    private static function normalise(string $value): string
    {
        return strtoupper((string) preg_replace('/[\s-]+/u', '', trim($value)));
    }
}
