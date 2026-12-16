<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Editor\Models\Template;
use App\Domains\Editor\Services\BlankDesignFactory;
use App\Domains\Events\Models\Event;
use App\Domains\Payments\Enums\OrderStatus;
use App\Domains\Payments\Enums\PaymentGateway;
use App\Domains\Payments\Models\Order;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Tests\TestCase;

/** An administrator publishes a customer's draft from the events table; without an approved payment a reason is required. */
final class AdminEventPublishTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Admin publish tests require the isolated MySQL test database.');
        }

        if (! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new \RuntimeException('Refusing to refresh a database without the _test suffix.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_an_administrator_publishes_a_paid_draft_without_a_new_order(): void
    {
        $event = $this->draft(paid: true);
        $admin = $this->administrator();

        $this->actingAs($admin)->post($this->publishUrl($event), $this->render(1))
            ->assertRedirect($this->publishPage($event))
            ->assertSessionHas('status', 'invitation-published');

        $event->refresh();
        $this->assertSame('published', $event->status->value);
        $this->assertSame(1, Order::query()->where('event_id', $event->getKey())->count());
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->getKey(), 'action' => 'event.published_by_admin', 'subject_id' => $event->getKey(), 'reason' => null]);
        $this->assertNotNull($event->design->refresh()->final_render_path);
    }

    public function test_an_unpaid_draft_needs_a_reason_and_is_settled_by_a_zero_amount_grant(): void
    {
        $event = $this->draft();
        $admin = $this->administrator();

        $this->actingAs($admin)->post($this->publishUrl($event), $this->render(1))->assertSessionHasErrors('reason');
        $this->assertSame('draft', $event->refresh()->status->value);

        $this->actingAs($admin)->post($this->publishUrl($event), $this->render(1) + ['reason' => 'هدية'])->assertSessionHasNoErrors();

        $event->refresh();
        $order = Order::query()->where('event_id', $event->getKey())->sole();
        $this->assertSame('published', $event->status->value);
        $this->assertTrue($event->is_paid);
        $this->assertSame(PaymentGateway::AdminGrant, $order->gateway);
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertSame('0', (string) $order->amount);
        $this->assertDatabaseHas('audit_logs', ['action' => 'event.published_by_admin', 'subject_id' => $event->getKey(), 'reason' => 'هدية']);
    }

    public function test_a_receipt_awaiting_review_blocks_publishing_without_payment(): void
    {
        $event = $this->draft();
        Order::factory()->manualTransfer()->create(['event_id' => $event->getKey(), 'user_id' => $event->user_id, 'status' => OrderStatus::Pending]);

        $this->actingAs($this->administrator())->post($this->publishUrl($event), $this->render(1) + ['reason' => 'هدية'])
            ->assertSessionHasErrors('publish');

        $this->assertSame('draft', $event->refresh()->status->value);
        $this->assertFalse($event->is_paid);
    }

    public function test_suspended_past_and_stale_drafts_are_refused(): void
    {
        $admin = $this->administrator();

        $suspended = $this->draft();
        $suspended->forceFill(['suspended_at' => now(), 'suspension_reason' => 'مراجعة'])->save();
        $this->actingAs($admin)->post($this->publishUrl($suspended), $this->render(1) + ['reason' => 'هدية'])->assertSessionHasErrors('publish');

        $past = $this->draft();
        $past->forceFill(['event_date' => now()->subDay()])->save();
        $this->actingAs($admin)->post($this->publishUrl($past), $this->render(1) + ['reason' => 'هدية'])->assertSessionHasErrors('publish');

        $stale = $this->draft();
        $this->actingAs($admin)->post($this->publishUrl($stale), $this->render(9) + ['reason' => 'هدية'])->assertSessionHasErrors('publish');

        $this->assertDatabaseMissing('orders', ['gateway' => PaymentGateway::AdminGrant->value]);
    }

    public function test_only_an_administrator_with_two_factor_can_publish_and_the_page_is_refused_to_others(): void
    {
        $event = $this->draft();
        $noTwoFactor = User::factory()->create(['role' => UserRole::Admin]);

        foreach ([$noTwoFactor, User::factory()->create(), $event->user] as $user) {
            $this->actingAs($user)->get($this->publishPage($event))->assertForbidden();
            $this->actingAs($user)->post($this->publishUrl($event), $this->render(1) + ['reason' => 'هدية'])->assertForbidden();
        }

        $this->assertSame('draft', $event->refresh()->status->value);
    }

    private function draft(bool $paid = false): Event
    {
        static $sequence = 0;
        $sequence++;

        $template = Template::factory()->create(['price_minor' => 25_000]);
        $event = Event::factory()->create(['template_id' => $template->getKey(), 'subdomain' => "admin-publish-{$sequence}"]);
        EventDesign::query()->forceCreate(['event_id' => $event->getKey(), ...app(BlankDesignFactory::class)->make()->toStorageColumns(), 'revision' => 1]);

        if ($paid) {
            Order::factory()->manualTransfer()->create([
                'event_id' => $event->getKey(),
                'user_id' => $event->user_id,
                'status' => OrderStatus::Completed,
                'completed_at' => now(),
                'transaction_id' => "manual-admin-publish-{$sequence}",
            ]);
            $event->forceFill(['is_paid' => true, 'paid_at' => now()])->save();
        }

        return $event->fresh(['user', 'design']);
    }

    /** @return array<string, mixed> */
    private function render(int $revision): array
    {
        return ['render' => UploadedFile::fake()->image('card.png', 1080, 1920), 'expectedRevision' => $revision];
    }

    private function publishUrl(Event $event): string
    {
        return "/app/studio/events/{$event->getKey()}/publish";
    }

    private function publishPage(Event $event): string
    {
        return $this->publishUrl($event);
    }

    private function administrator(): User
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        app(EnableTwoFactorAuthentication::class)($admin);
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();

        return $admin->fresh();
    }
}
