<?php

declare(strict_types=1);

namespace App\Domains\Events\Services;

use App\Domains\Events\DTOs\CreateEventData;
use App\Domains\Events\Enums\EventCategory;

final class EventSubdomainGenerator
{
    /** @var list<string> */
    private const RESERVED = [
        'admin', 'api', 'app', 'assets', 'dashboard', 'dev', 'login', 'mail', 'methaq',
        'register', 'smtp', 'staging', 'static', 'status', 'support', 'www',
    ];

    /** The brand word stays in administrators' addresses only; customers' addresses never contain it. */
    private const BRAND = 'methaq';

    /** DNS label limit. */
    private const MAXIMUM_LENGTH = 63;

    private const SUFFIX_ALPHABET = 'abcdefghijklmnopqrstuvwxyz0123456789';

    private const SUFFIX_LENGTH = 4;

    /**
     * Every label is base-YEAR-xxxx. The random suffix is always present, so a retry after a
     * collision produces a different label; $attempt is kept for the caller's retry loop.
     */
    public function generate(CreateEventData $data, EventCategory $category, int $attempt, bool $administrator = false): string
    {
        $base = SubdomainSlug::fromTitle($data->title);
        if (! $administrator) {
            $base = trim((string) preg_replace('/-{2,}/', '-', str_replace(self::BRAND, '', $base)), '-');
        }
        if ($base === '') {
            $base = str_replace('_', '-', $category->value);
        }
        $reserved = $administrator ? array_values(array_diff(self::RESERVED, [self::BRAND])) : self::RESERVED;
        if (in_array($base, $reserved, true)) {
            $base = 'event-'.$base;
        }

        $year = $data->eventDate->setTimezone($data->timezone)->format('Y');
        $suffix = self::randomSuffix();
        $maximumBaseLength = self::MAXIMUM_LENGTH - strlen($year) - strlen($suffix) - 2;
        $base = trim(substr($base, 0, $maximumBaseLength), '-');

        return $base.'-'.$year.'-'.$suffix;
    }

    /** Four characters from a-z0-9 drawn from random_bytes, rejecting bytes that would bias the alphabet. */
    private static function randomSuffix(): string
    {
        $alphabetLength = strlen(self::SUFFIX_ALPHABET);
        $unbiasedLimit = intdiv(256, $alphabetLength) * $alphabetLength;
        $suffix = '';

        while (strlen($suffix) < self::SUFFIX_LENGTH) {
            foreach (str_split(random_bytes(self::SUFFIX_LENGTH)) as $byte) {
                $value = ord($byte);
                if ($value < $unbiasedLimit && strlen($suffix) < self::SUFFIX_LENGTH) {
                    $suffix .= self::SUFFIX_ALPHABET[$value % $alphabetLength];
                }
            }
        }

        return $suffix;
    }
}
