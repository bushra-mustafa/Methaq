<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domains\Events\Models\Event;
use App\Domains\Events\Services\InvitationScheduleLabels;
use Carbon\CarbonImmutable;
use Tests\TestCase;

final class InvitationScheduleLabelsTest extends TestCase
{
    public function test_the_event_date_is_written_in_arabic_in_the_invitation_timezone(): void
    {
        $labels = new InvitationScheduleLabels;

        $this->assertSame(
            'الأحد 20 ديسمبر 2026، 8:00 مساءً (بتوقيت ليبيا)',
            $labels->eventDate($this->event(eventDate: '2026-12-20 18:00:00', expiresAt: '2026-12-22 22:00:00')),
        );
    }

    public function test_midnight_and_noon_use_twelve_hour_time_with_the_right_period(): void
    {
        $labels = new InvitationScheduleLabels;

        $this->assertSame(
            'الاثنين 21 ديسمبر 2026، 12:30 صباحاً (بتوقيت ليبيا)',
            $labels->eventDate($this->event(eventDate: '2026-12-20 22:30:00', expiresAt: '2026-12-22 22:00:00')),
        );
        $this->assertSame(
            'الأحد 20 ديسمبر 2026، 12:05 مساءً (بتوقيت ليبيا)',
            $labels->eventDate($this->event(eventDate: '2026-12-20 10:05:00', expiresAt: '2026-12-22 22:00:00')),
        );
    }

    public function test_the_event_date_crosses_into_the_next_day_in_the_invitation_timezone(): void
    {
        $labels = new InvitationScheduleLabels;

        $this->assertSame(
            'الاثنين 21 ديسمبر 2026، 1:30 صباحاً (بتوقيت ليبيا)',
            $labels->eventDate($this->event(eventDate: '2026-12-20 23:30:00', expiresAt: '2026-12-22 22:00:00')),
        );
    }

    public function test_the_timezone_suffix_is_only_written_for_libya(): void
    {
        config(['methaq.invitation_timezone' => 'UTC']);

        $this->assertSame(
            'الأحد 20 ديسمبر 2026، 6:00 مساءً',
            (new InvitationScheduleLabels)->eventDate($this->event(eventDate: '2026-12-20 18:00:00', expiresAt: '2026-12-22 22:00:00')),
        );
    }

    public function test_the_expiry_names_the_last_day_the_link_works(): void
    {
        $labels = new InvitationScheduleLabels;

        $this->assertSame(
            'نهاية يوم الثلاثاء 22 ديسمبر',
            $labels->expiry($this->event(eventDate: '2026-12-20 18:00:00', expiresAt: '2026-12-22 22:00:00')),
        );
    }

    public function test_the_expiry_is_read_in_the_invitation_timezone_not_utc(): void
    {
        $labels = new InvitationScheduleLabels;

        // 2026-12-23 00:00 Libya time is 2026-12-22 22:00 UTC: the last open day is still the 22nd.
        $this->assertSame(
            'نهاية يوم الثلاثاء 22 ديسمبر',
            $labels->expiry($this->event(eventDate: '2026-12-20 18:00:00', expiresAt: '2026-12-22 22:00:00')),
        );
    }

    private function event(string $eventDate, string $expiresAt): Event
    {
        $event = new Event;
        $event->forceFill([
            'event_date' => CarbonImmutable::parse($eventDate, 'UTC'),
            'expires_at' => CarbonImmutable::parse($expiresAt, 'UTC'),
            'timezone' => 'Africa/Tripoli',
        ]);

        return $event;
    }
}
