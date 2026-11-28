<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domains\Events\Models\Event;
use App\Domains\Payments\Services\TransferReference;
use PHPUnit\Framework\TestCase;

final class TransferReferenceTest extends TestCase
{
    public function test_the_reference_pads_the_event_number_to_six_digits(): void
    {
        $this->assertSame('MQ-000016', TransferReference::forEvent($this->event(16)));
        $this->assertSame('MQ-123456', TransferReference::forEvent($this->event(123456)));
    }

    public function test_matching_ignores_case_spaces_dashes_and_surrounding_whitespace(): void
    {
        $event = $this->event(16);

        $this->assertTrue(TransferReference::matches('MQ-000016', $event));
        $this->assertTrue(TransferReference::matches('  mq 000016 ', $event));
        $this->assertTrue(TransferReference::matches('mq000016', $event));
        $this->assertTrue(TransferReference::matches('MQ - 0000-16', $event));
    }

    public function test_a_reference_of_another_event_or_a_different_number_does_not_match(): void
    {
        $event = $this->event(16);

        $this->assertFalse(TransferReference::matches('MQ-000017', $event));
        $this->assertFalse(TransferReference::matches('MQ-00016', $event));
        $this->assertFalse(TransferReference::matches('', $event));
        $this->assertFalse(TransferReference::matches('16', $event));
    }

    private function event(int $id): Event
    {
        $event = new Event;
        $event->forceFill(['id' => $id]);

        return $event;
    }
}
