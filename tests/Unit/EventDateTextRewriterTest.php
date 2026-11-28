<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domains\Editor\Services\EventDateTextRewriter;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class EventDateTextRewriterTest extends TestCase
{
    /** Friday 5 March 2027 in Africa/Tripoli. */
    private function eventDate(): CarbonImmutable
    {
        return CarbonImmutable::parse('2027-03-05 12:00', 'Africa/Tripoli');
    }

    /** @return array<string, array{string, string}> */
    public static function sampleDates(): array
    {
        return [
            'day and month without a year keep the template width and separators' => ['18 / 9', '05 / 3'],
            'two-digit day and month with a year' => ['19 / 06 / 2027', '05 / 03 / 2027'],
            'weekday on its own line before the date' => ["يوم السبت\n31 / 10 / 2027", "يوم الجمعة\n05 / 03 / 2027"],
            'compact weekday and date' => ['السبت 12/6/2027', 'الجمعة 05/3/2027'],
            'single-digit day with a two-digit month' => ['2/10/2027', '5/03/2027'],
        ];
    }

    #[DataProvider('sampleDates')]
    public function test_date_text_takes_the_event_date_and_keeps_the_template_layout(string $sample, string $expected): void
    {
        $result = $this->rewriter()->rewrite($this->design([$this->textLayer('date', $sample)]), [], $this->eventDate());

        $this->assertSame($expected, $result['design_json']['layers'][0]['content']);
    }

    public function test_event_day_is_written_in_the_invitation_timezone(): void
    {
        // 23:30 UTC on 4 March is already 01:30 on 5 March in Tripoli.
        $utcEvent = CarbonImmutable::parse('2027-03-04 23:30', 'UTC');

        $result = $this->rewriter()->rewrite($this->design([$this->textLayer('date', '18 / 9')]), [], $utcEvent);

        $this->assertSame('05 / 3', $result['design_json']['layers'][0]['content']);
    }

    public function test_only_date_and_event_date_layers_change(): void
    {
        $layers = [
            $this->textLayer('date', '18 / 9'),
            $this->textLayer('event-date', 'السبت 12/6/2027'),
            $this->textLayer('details', "السبت 12/6/2027 · السادسة مساءً\nقاعة ميثاق"),
            $this->textLayer('date_note', 'الخميس، الثامنة مساءً'),
            $this->textLayer('date_label', 'الموعد'),
            ['id' => 'date', 'type' => 'shape', 'width' => 10],
        ];

        $result = $this->rewriter()->rewrite($this->design($layers), [], $this->eventDate());

        $this->assertSame('05 / 3', $result['design_json']['layers'][0]['content']);
        $this->assertSame('الجمعة 05/3/2027', $result['design_json']['layers'][1]['content']);
        $this->assertSame("السبت 12/6/2027 · السادسة مساءً\nقاعة ميثاق", $result['design_json']['layers'][2]['content']);
        $this->assertSame('الخميس، الثامنة مساءً', $result['design_json']['layers'][3]['content']);
        $this->assertSame('الموعد', $result['design_json']['layers'][4]['content']);
        $this->assertSame(['id' => 'date', 'type' => 'shape', 'width' => 10], $result['design_json']['layers'][5]);
    }

    public function test_cover_date_label_is_rewritten_and_the_time_is_kept(): void
    {
        $scene = ['cover' => ['heading' => 'فرحة التخرّج', 'dateLabel' => 'السبت 12/6/2027 · السادسة مساءً']];

        $result = $this->rewriter()->rewrite([], $scene, $this->eventDate());

        $this->assertSame('الجمعة 05/3/2027 · السادسة مساءً', $result['scene_json']['cover']['dateLabel']);
        $this->assertSame('فرحة التخرّج', $result['scene_json']['cover']['heading']);
    }

    public function test_scene_without_a_cover_is_left_unchanged(): void
    {
        $scene = ['backdrop' => ['kind' => 'halo']];

        $result = $this->rewriter()->rewrite([], $scene, $this->eventDate());

        $this->assertSame($scene, $result['scene_json']);
    }

    public function test_numbers_that_are_not_dates_stay_unchanged(): void
    {
        $result = $this->rewriter()->rewrite($this->design([$this->textLayer('date', 'قاعة 2 من 10')]), [], $this->eventDate());

        $this->assertSame('قاعة 2 من 10', $result['design_json']['layers'][0]['content']);
    }

    private function rewriter(): EventDateTextRewriter
    {
        return new EventDateTextRewriter;
    }

    /** @param list<array<string, mixed>> $layers @return array<string, mixed> */
    private function design(array $layers): array
    {
        return ['schemaVersion' => 1, 'layers' => $layers];
    }

    /** @return array<string, mixed> */
    private function textLayer(string $id, string $content): array
    {
        return ['id' => $id, 'type' => 'text', 'content' => $content];
    }
}
