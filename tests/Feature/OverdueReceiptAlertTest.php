<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Editor\Models\Template;
use App\Domains\Events\Models\Event;
use App\Domains\Payments\Models\Order;
use App\Domains\Payments\Notifications\OverdueReceiptNotification;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class OverdueReceiptAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Payment review integration tests require the isolated MySQL test database.');
        }

        if (! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new \RuntimeException('Refusing to refresh a database without the _test suffix.');
        }
    }

    public function test_each_receipt_past_the_review_window_alerts_the_administrator_once(): void
    {
        Notification::fake();
        config(['methaq.payment.review_alert_email' => 'review@example.test']);
        $overdue = $this->pendingOrder(now()->subHours(30));
        $alsoOverdue = $this->pendingOrder(now()->subHours(40));
        $recent = $this->pendingOrder(now()->subHour());

        $this->artisan('methaq:alert-overdue-receipts')->assertSuccessful();
        $this->artisan('methaq:alert-overdue-receipts')->assertSuccessful();

        Notification::assertSentOnDemandTimes(OverdueReceiptNotification::class, 2);
        Notification::assertSentOnDemand(OverdueReceiptNotification::class, fn (OverdueReceiptNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === 'review@example.test');
        $this->assertNotNull($overdue->refresh()->review_alerted_at);
        $this->assertNotNull($alsoOverdue->refresh()->review_alerted_at);
        $this->assertNull($recent->refresh()->review_alerted_at);
    }

    public function test_nothing_is_sent_or_claimed_without_an_administrator_address(): void
    {
        Notification::fake();
        Log::spy();
        config(['methaq.payment.review_alert_email' => null]);
        $order = $this->pendingOrder(now()->subHours(30));

        $this->artisan('methaq:alert-overdue-receipts')->assertSuccessful();

        Notification::assertNothingSent();
        Log::shouldHaveReceived('warning')->once();
        $this->assertNull($order->refresh()->review_alerted_at);
    }

    private function pendingOrder(DateTimeInterface $createdAt): Order
    {
        $template = Template::factory()->create(['price_minor' => 25_000]);
        $event = Event::factory()->create(['template_id' => $template->getKey()]);

        return Order::factory()->manualTransfer()->create(['event_id' => $event->getKey(), 'created_at' => $createdAt])->load(['user', 'event']);
    }
}
