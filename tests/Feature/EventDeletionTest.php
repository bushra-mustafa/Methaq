<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Events\Enums\EventCategory;
use App\Domains\Events\Enums\EventStatus;
use App\Domains\Events\Models\Event;
use App\Domains\Payments\Models\Order;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class EventDeletionTest extends TestCase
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-01 00:00:00 UTC'));
    }

    public function test_owner_deletes_an_unpaid_draft_and_it_leaves_every_owner_and_guest_page(): void
    {
        $owner = User::factory()->create();
        $draft = $this->event($owner);
        $subdomain = $draft->subdomain;

        $this->actingAs($owner)
            ->delete("/app/events/{$draft->getKey()}")
            ->assertRedirect(route('app.dashboard'))
            ->assertSessionHas('status', 'event-deleted');

        $this->assertSoftDeleted('events', ['id' => $draft->getKey()]);
        $this->assertNotNull(Event::withTrashed()->whereKey($draft->getKey())->sole()->deleted_at);
        $this->assertSame(0, Event::query()->where('user_id', $owner->getKey())->count());
        $this->assertSame(1, Event::withTrashed()->where('subdomain', $subdomain)->count());

        $this->actingAs($owner)->withoutVite()->get('/app')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('events', 0));

        $this->actingAs($owner)->get("/app/events/{$draft->getKey()}")->assertNotFound();
        $this->get("http://{$subdomain}.".config('methaq.invitation_domain').'/')->assertNotFound();
    }

    public function test_deletion_is_refused_for_paid_published_pending_or_foreign_events(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $paid = $this->event($owner, ['is_paid' => true, 'paid_at' => now()]);
        $published = $this->event($owner, ['status' => EventStatus::Published, 'is_paid' => true, 'paid_at' => now(), 'published_at' => now()]);
        $pending = $this->event($owner);
        Order::factory()->manualTransfer()->create(['event_id' => $pending->getKey(), 'user_id' => $owner->getKey(), 'status' => 'pending']);
        $foreign = $this->event($other);

        $this->actingAs($owner)->delete("/app/events/{$paid->getKey()}")->assertForbidden();
        $this->actingAs($owner)->delete("/app/events/{$published->getKey()}")->assertForbidden();
        $this->actingAs($owner)->delete("/app/events/{$pending->getKey()}")->assertForbidden();
        $this->actingAs($other)->delete("/app/events/{$pending->getKey()}")->assertForbidden();
        $this->actingAs($owner)->delete("/app/events/{$foreign->getKey()}")->assertForbidden();
        $this->actingAs($admin)->delete("/app/events/{$pending->getKey()}")->assertForbidden();

        foreach ([$paid, $published, $pending, $foreign] as $event) {
            $this->assertNull($event->refresh()->deleted_at);
        }
    }

    public function test_event_page_hides_deletion_while_a_payment_is_pending(): void
    {
        $owner = User::factory()->create();
        $pending = $this->event($owner);
        Order::factory()->manualTransfer()->create(['event_id' => $pending->getKey(), 'user_id' => $owner->getKey(), 'status' => 'pending']);

        $this->actingAs($owner)->withoutVite()->get("/app/events/{$pending->getKey()}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('canDelete', false));
    }

    public function test_full_event_limit_message_is_neutral_and_names_the_way_out(): void
    {
        config(['methaq.limits.max_open_events' => 2]);
        $user = User::factory()->create();
        Event::factory()->count(2)->create(['user_id' => $user->getKey()])->each(fn (Event $event) => EventDesign::factory()->create(['event_id' => $event->getKey()]));

        $this->actingAs($user)->post('/app/events', [
            'title' => 'مناسبة تجريبية',
            'category' => EventCategory::Wedding->value,
            'template_id' => null,
            'event_date' => '2027-12-20T19:30',
            'timezone' => 'Africa/Tripoli',
        ])->assertSessionHasErrors([
            'title' => 'تم بلوغ الحد الأقصى من المناسبات المفتوحة (2). يمكن حذف مسودة غير مدفوعة، أو انتظار انتهاء إحدى المناسبات.',
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function event(User $owner, array $overrides = []): Event
    {
        $event = Event::factory()->create(array_merge([
            'user_id' => $owner->getKey(),
            'status' => EventStatus::Draft,
            'is_paid' => false,
        ], $overrides));
        EventDesign::factory()->create(['event_id' => $event->getKey()]);

        return $event;
    }
}
