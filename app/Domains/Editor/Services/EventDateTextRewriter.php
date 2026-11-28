<?php

declare(strict_types=1);

namespace App\Domains\Editor\Services;

use App\Domains\Editor\Enums\LayerType;
use Carbon\CarbonImmutable;

/**
 * Writes the event's date into the sample date text of a new or edited draft. Only the date-like part of
 * the text changes: the template's separators and digit widths are kept, a year is written only when the
 * sample had one, and an Arabic weekday word is replaced by the event's weekday.
 */
final class EventDateTextRewriter
{
    /** @var list<string> */
    private const DATE_LAYER_IDS = ['date', 'event-date'];

    private const DATE_PATTERN = '/(?<![0-9])(?<day>[0-9]{1,2})(?<separator>\s*\/\s*)(?<month>[0-9]{1,2})(?:(?<yearSeparator>\s*\/\s*)(?<year>[0-9]{4}))?(?![0-9])/u';

    private const WEEKDAY_PATTERN = '/(?<!\p{L})(?:الأحد|الاثنين|الثلاثاء|الأربعاء|الخميس|الجمعة|السبت)(?!\p{L})/u';

    /** Indexed by CarbonImmutable::dayOfWeek (0 = Sunday). */
    private const WEEKDAY_NAMES = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    /**
     * @param  array<string, mixed>  $designJson
     * @param  array<string, mixed>  $sceneJson
     * @return array{design_json: array<string, mixed>, scene_json: array<string, mixed>}
     */
    public function rewrite(array $designJson, array $sceneJson, CarbonImmutable $eventDate): array
    {
        $date = $eventDate->setTimezone((string) config('methaq.invitation_timezone'));

        return [
            'design_json' => $this->rewriteDesign($designJson, $date),
            'scene_json' => $this->rewriteScene($sceneJson, $date),
        ];
    }

    /**
     * @param  array<string, mixed>  $designJson
     * @return array<string, mixed>
     */
    private function rewriteDesign(array $designJson, CarbonImmutable $date): array
    {
        if (! isset($designJson['layers']) || ! is_array($designJson['layers'])) {
            return $designJson;
        }

        foreach ($designJson['layers'] as $index => $layer) {
            if (! is_array($layer)
                || ($layer['type'] ?? null) !== LayerType::Text->value
                || ! in_array($layer['id'] ?? null, self::DATE_LAYER_IDS, true)
                || ! is_string($layer['content'] ?? null)
            ) {
                continue;
            }

            $designJson['layers'][$index]['content'] = $this->rewriteText($layer['content'], $date);
        }

        return $designJson;
    }

    /**
     * @param  array<string, mixed>  $sceneJson
     * @return array<string, mixed>
     */
    private function rewriteScene(array $sceneJson, CarbonImmutable $date): array
    {
        if (isset($sceneJson['cover']) && is_array($sceneJson['cover']) && is_string($sceneJson['cover']['dateLabel'] ?? null)) {
            $sceneJson['cover']['dateLabel'] = $this->rewriteText($sceneJson['cover']['dateLabel'], $date);
        }

        return $sceneJson;
    }

    private function rewriteText(string $text, CarbonImmutable $date): string
    {
        if (preg_match(self::DATE_PATTERN, $text) !== 1) {
            return $text;
        }

        $rewritten = preg_replace_callback(
            self::DATE_PATTERN,
            fn (array $match): string => $this->dateReplacement($match, $date),
            $text,
        ) ?? $text;

        return preg_replace_callback(
            self::WEEKDAY_PATTERN,
            static fn (): string => self::WEEKDAY_NAMES[$date->dayOfWeek],
            $rewritten,
        ) ?? $rewritten;
    }

    /** @param array<string, string> $match */
    private function dateReplacement(array $match, CarbonImmutable $date): string
    {
        $day = str_pad((string) $date->day, strlen($match['day']), '0', STR_PAD_LEFT);
        $month = str_pad((string) $date->month, strlen($match['month']), '0', STR_PAD_LEFT);
        $year = ($match['year'] ?? '') === '' ? '' : $match['yearSeparator'].$date->year;

        return $day.$match['separator'].$month.$year;
    }
}
