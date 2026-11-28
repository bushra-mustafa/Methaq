<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Events\Models\Event;
use App\Domains\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class EventCreationValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Event integration tests require the isolated MySQL test database.');
        }

        if (! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new \RuntimeException('Refusing to refresh a database without the _test suffix.');
        }
    }

    public function test_title_longer_than_200_characters_is_rejected_with_an_arabic_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/app/events', $this->validPayload(['title' => str_repeat('م', 201)]))
            ->assertSessionHasErrors(['title' => 'يجب ألا يزيد عنوان المناسبة على 200 حرف.']);

        $this->assertDatabaseCount('events', 0);
    }

    public function test_timezone_other_than_the_configured_zone_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/app/events', $this->validPayload(['timezone' => 'Europe/London']))
            ->assertSessionHasErrors(['timezone' => 'مواعيد الدعوات محددة بتوقيت ليبيا ولا تُغيَّر.']);

        $this->assertDatabaseCount('events', 0);
    }

    public function test_missing_fields_and_unknown_category_use_arabic_messages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/app/events', $this->validPayload([
            'title' => '',
            'category' => 'weddings',
        ]))->assertSessionHasErrors([
            'title' => 'حقل عنوان المناسبة مطلوب.',
            'category' => 'قيمة نوع المناسبة المحددة غير صالحة.',
        ]);

        $this->assertDatabaseCount('events', 0);
    }

    public function test_configured_timezone_creates_the_event_in_tripoli(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/app/events', $this->validPayload(['event_date' => '2027-12-20T19:30']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Africa/Tripoli', Event::query()->sole()->timezone);
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'مناسبة تجريبية',
            'category' => 'wedding',
            'template_id' => null,
            'event_date' => '2027-12-20T19:30',
            'timezone' => 'Africa/Tripoli',
        ], $overrides);
    }
}
