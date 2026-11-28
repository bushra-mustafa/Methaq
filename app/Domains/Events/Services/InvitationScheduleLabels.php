<?php

declare(strict_types=1);

namespace App\Domains\Events\Services;

use App\Domains\Events\Models\Event;
use Carbon\CarbonImmutable;

/** Arabic schedule wording for the owner and guest pages, in the invitation timezone. */
final class InvitationScheduleLabels
{
    /** @var array<int, string> Carbon weekday (0 = Sunday) to Arabic name. */
    private const WEEKDAYS = [
        0 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة', 6 => 'السبت',
    ];

    /** @var array<int, string> */
    private const MONTHS = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
        7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
    ];

    /** Example: «الأحد 20 ديسمبر 2026، 8:00 مساءً (بتوقيت ليبيا)». */
    public function eventDate(Event $event): string
    {
        $timezone = $this->timezone();
        $start = CarbonImmutable::instance($event->event_date)->setTimezone($timezone);
        $hour = (int) $start->format('G');
        $displayHour = $hour % 12 === 0 ? 12 : $hour % 12;
        $period = $hour < 12 ? 'صباحاً' : 'مساءً';
        $time = sprintf('%d:%02d %s', $displayHour, (int) $start->format('i'), $period);
        $label = sprintf('%s %d %s %d، %s', $this->weekday($start), $start->day, $this->month($start), $start->year, $time);

        return $timezone === 'Africa/Tripoli' ? $label.' (بتوقيت ليبيا)' : $label;
    }

    /** Example: «نهاية يوم الثلاثاء 22 ديسمبر», the last calendar day the link works. */
    public function expiry(Event $event): string
    {
        $lastDay = CarbonImmutable::instance($event->expires_at)->setTimezone($this->timezone())->subSecond();

        return sprintf('نهاية يوم %s %d %s', $this->weekday($lastDay), $lastDay->day, $this->month($lastDay));
    }

    private function weekday(CarbonImmutable $date): string
    {
        return self::WEEKDAYS[(int) $date->format('w')];
    }

    private function month(CarbonImmutable $date): string
    {
        return self::MONTHS[(int) $date->format('n')];
    }

    private function timezone(): string
    {
        return (string) config('methaq.invitation_timezone', 'Africa/Tripoli');
    }
}
