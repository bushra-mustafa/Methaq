<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Editor\Enums\TemplateFeature;
use App\Domains\Editor\Models\Template;
use App\Domains\Events\Models\Event;
use App\Domains\Payments\Actions\CreateManualPaymentAction;
use App\Domains\Payments\Models\BankAccount;
use App\Domains\Payments\Models\Order;
use App\Domains\Payments\Services\PaymentReviewSettings;
use App\Domains\Payments\Services\TransferReference;
use App\Domains\Users\Enums\ContactIcon;
use App\Domains\Users\Models\ContactChannel;
use App\Domains\Users\Models\WhatsAppMessage;
use App\Domains\Users\Services\WhatsAppOutbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class PaymentTransferDetailsTest extends TestCase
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

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['methaq.payment.bank_transfer' => ['bank_name' => null, 'account_name' => null, 'account_number' => '0012345678', 'iban' => null]]);
    }

    public function test_the_payment_page_states_the_reference_review_window_contact_and_rsvp_switch(): void
    {
        $event = $this->draftEvent(priceMinor: 25_000);
        DB::table('settings')->updateOrInsert(['key' => PaymentReviewSettings::KEY], ['value' => '48', 'created_at' => now(), 'updated_at' => now()]);
        ContactChannel::factory()->create(['name' => 'Email', 'icon' => ContactIcon::Envelope, 'url' => 'mailto:info@example.test', 'sort_order' => 1]);
        ContactChannel::factory()->create(['name' => 'WhatsApp', 'icon' => ContactIcon::Whatsapp, 'url' => 'https://wa.me/218910000001', 'sort_order' => 2]);

        $this->actingAs($event->user)->withoutVite()->get("/app/events/{$event->getKey()}/payment")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('payment.transferReference', TransferReference::forEvent($event))
                ->where('payment.reviewWindowHours', 48)
                ->where('payment.contactPhone', 'https://wa.me/218910000001')
                ->where('payment.rsvpEnabled', true));
    }

    public function test_a_locked_rsvp_turns_the_switch_off_and_no_contact_channel_leaves_the_phone_empty(): void
    {
        $event = $this->draftEvent(priceMinor: 25_000, locked: [TemplateFeature::Rsvp]);

        $this->actingAs($event->user)->withoutVite()->get("/app/events/{$event->getKey()}/payment")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('payment.rsvpEnabled', false)
                ->where('payment.contactPhone', null)
                ->where('payment.reviewWindowHours', 24));
    }

    public function test_a_receipt_without_a_matching_reference_amount_or_recent_date_is_refused(): void
    {
        $event = $this->draftEvent(priceMinor: 25_000);
        $zone = (string) config('methaq.invitation_timezone');

        $this->actingAs($event->user)
            ->post("/app/events/{$event->getKey()}/payment", $this->receipt($event, ['transfer_reference' => 'MQ-999999']))
            ->assertSessionHasErrors('transfer_reference');
        $this->post("/app/events/{$event->getKey()}/payment", $this->receipt($event, ['transfer_date' => now($zone)->subDays(31)->toDateString()]))
            ->assertSessionHasErrors('transfer_date');
        $this->post("/app/events/{$event->getKey()}/payment", $this->receipt($event, ['transfer_date' => now($zone)->addDay()->toDateString()]))
            ->assertSessionHasErrors('transfer_date');
        $this->post("/app/events/{$event->getKey()}/payment", $this->receipt($event, ['transferred_amount' => 24]))
            ->assertSessionHasErrors('transferred_amount');
        $this->post("/app/events/{$event->getKey()}/payment", ['receipt' => UploadedFile::fake()->image('receipt.jpg')])
            ->assertSessionHasErrors(['transfer_reference', 'transfer_date', 'transferred_amount']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_transfer_dated_thirty_days_ago_is_within_the_window(): void
    {
        $event = $this->draftEvent(priceMinor: 25_000);
        $zone = (string) config('methaq.invitation_timezone');

        $this->actingAs($event->user)
            ->post("/app/events/{$event->getKey()}/payment", $this->receipt($event, ['transfer_date' => now($zone)->subDays(30)->toDateString()]))
            ->assertSessionDoesntHaveErrors('transfer_date');
    }

    public function test_the_receiving_account_is_required_when_accounts_exist_and_must_be_active(): void
    {
        $event = $this->draftEvent(priceMinor: 25_000);
        BankAccount::factory()->create(['is_active' => true]);
        $inactive = BankAccount::factory()->create(['is_active' => false]);

        $this->actingAs($event->user)
            ->post("/app/events/{$event->getKey()}/payment", $this->receipt($event, ['bank_account_id' => null]))
            ->assertSessionHasErrors('bank_account_id');
        $this->post("/app/events/{$event->getKey()}/payment", $this->receipt($event, ['bank_account_id' => $inactive->getKey()]))
            ->assertSessionHasErrors('bank_account_id');
    }

    public function test_the_action_stores_the_transfer_details_on_the_pending_order(): void
    {
        $event = $this->draftEvent(priceMinor: 25_000);
        $account = BankAccount::factory()->create(['is_active' => true]);

        $order = app(CreateManualPaymentAction::class)->execute(
            $event->user,
            $event,
            UploadedFile::fake()->image('receipt.jpg'),
            transferReference: strtolower(TransferReference::forEvent($event)),
            transferDate: now((string) config('methaq.invitation_timezone'))->toDateString(),
            transferredAmountLyd: 25,
            bankAccountId: $account->getKey(),
        );

        $order->refresh();
        $this->assertSame(TransferReference::forEvent($event), $order->transfer_reference);
        $this->assertSame(now((string) config('methaq.invitation_timezone'))->toDateString(), $order->transfer_date);
        $this->assertSame(25_000, (int) $order->transferred_amount_minor);
        $this->assertSame($account->getKey(), $order->bank_account_id);
        $this->assertNull($order->review_alerted_at);
    }

    public function test_the_action_refuses_a_reference_or_amount_that_does_not_match_the_order_and_keeps_nothing(): void
    {
        $event = $this->draftEvent(priceMinor: 25_000);
        $today = now((string) config('methaq.invitation_timezone'))->toDateString();

        try {
            app(CreateManualPaymentAction::class)->execute($event->user, $event, UploadedFile::fake()->image('receipt.jpg'), transferReference: 'MQ-999999', transferDate: $today, transferredAmountLyd: 25);
            $this->fail('A mismatched reference must be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('transfer_reference', $exception->errors());
        }

        try {
            app(CreateManualPaymentAction::class)->execute($event->user, $event, UploadedFile::fake()->image('receipt.jpg'), transferReference: TransferReference::forEvent($event), transferDate: $today, transferredAmountLyd: 30);
            $this->fail('A mismatched amount must be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('transferred_amount', $exception->errors());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_administrator_receipt_message_names_the_transfer_reference(): void
    {
        config(['cloudmsg.enabled' => true, 'cloudmsg.admin_phone' => '+218910000099']);
        $event = $this->draftEvent(priceMinor: 25_000);
        $order = Order::factory()->manualTransfer()->create(['event_id' => $event->getKey(), 'transfer_reference' => TransferReference::forEvent($event)])->load('user');

        app(WhatsAppOutbox::class)->receiptSubmitted($order);

        $message = WhatsAppMessage::query()->where('kind', 'receipt')->sole();
        $this->assertStringContainsString('رقم المرجع: '.TransferReference::forEvent($event), $message->body);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function receipt(Event $event, array $overrides = []): array
    {
        return array_merge([
            'receipt' => UploadedFile::fake()->image('receipt.jpg'),
            'transfer_reference' => TransferReference::forEvent($event),
            'transfer_date' => now((string) config('methaq.invitation_timezone'))->toDateString(),
            'transferred_amount' => 25,
        ], $overrides);
    }

    /** @param list<TemplateFeature> $locked */
    private function draftEvent(int $priceMinor, array $locked = []): Event
    {
        $template = Template::factory()->create(['price_minor' => $priceMinor, 'locked_features' => $locked]);

        return Event::factory()->create(['template_id' => $template->getKey()])->load(['user', 'template']);
    }
}
