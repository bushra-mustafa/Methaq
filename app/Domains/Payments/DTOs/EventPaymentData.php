<?php

declare(strict_types=1);

namespace App\Domains\Payments\DTOs;

use App\Domains\Editor\Enums\TemplateFeature;
use App\Domains\Events\Models\Event;
use App\Domains\Payments\Enums\OrderStatus;
use App\Domains\Payments\Enums\PaymentGateway;
use App\Domains\Payments\Enums\PaymentRejectionReason;
use App\Domains\Payments\Models\Order;
use App\Domains\Payments\Services\FreeOffers;
use App\Domains\Payments\Services\LydAmount;
use App\Domains\Payments\Services\ManualPaymentEligibility;
use App\Domains\Payments\Services\TransferReference;

/**
 * What the owner sees about paying for one event. Never exposes the receipt path,
 * its hash or internal order identifiers.
 */
final readonly class EventPaymentData
{
    /**
     * @param  'paid'|'pending_review'|'rejected'|'awaiting_receipt'  $state
     * @param  list<array{bankName: string|null, accountName: string|null, accountNumber: string|null, iban: string|null}>  $bankAccounts
     * @param  array{title: string, description: string|null, spotsTotal: int, spotsLeft: int, endsAt: string}|null  $freeOffer
     * @param  list<string>  $includedFeatures
     * @param  list<string>  $lockedFeatures
     * @param  array{amountLabel: string, status: string, submittedAt: string, reviewedAt: string|null}|null  $latestOrder
     * @param  string  $transferReference  the reference the owner states with her transfer, for example MQ-000016
     * @param  int  $reviewWindowHours  how long a receipt may wait before an administrator is reminded
     * @param  string|null  $contactPhone  the team's phone or WhatsApp link, or null when none is configured
     * @param  bool  $rsvpEnabled  whether the invitation includes guest replies
     */
    public function __construct(
        public string $state,
        public ?string $priceLabel,
        public array $bankAccounts,
        public array $includedFeatures,
        public array $lockedFeatures,
        public bool $canSubmit,
        public ?string $blocker,
        public ?array $latestOrder,
        public ?string $rejectionMessage = null,
        public ?array $freeOffer = null,
        public bool $paidByOffer = false,
        public string $transferReference = '',
        public int $reviewWindowHours = 24,
        public ?string $contactPhone = null,
        public bool $rsvpEnabled = false,
    ) {}

    public static function fromEvent(Event $event, ManualPaymentEligibility $eligibility, ?FreeOffers $offers = null, int $reviewWindowHours = 24, ?string $contactPhone = null): self
    {
        $openOrder = $eligibility->openOrder($event);
        $latestOrder = Order::query()->where('event_id', $event->getKey())->latest('id')->first();
        $blocker = $eligibility->blocker($event, $openOrder);
        $priceMinor = $eligibility->priceMinor($event);
        $included = $eligibility->entitlements($event);

        $state = match (true) {
            $event->is_paid || $openOrder?->status === OrderStatus::Completed => 'paid',
            $openOrder?->status === OrderStatus::Pending => 'pending_review',
            $latestOrder?->status === OrderStatus::Failed => 'rejected',
            default => 'awaiting_receipt',
        };

        return new self(
            state: $state,
            priceLabel: $priceMinor > 0 ? LydAmount::format($priceMinor) : null,
            bankAccounts: $eligibility->bankAccounts(),
            includedFeatures: array_map(fn (TemplateFeature $feature): string => $feature->getLabel(), $included),
            lockedFeatures: array_values(array_map(
                fn (TemplateFeature $feature): string => $feature->getLabel(),
                array_filter(TemplateFeature::cases(), fn (TemplateFeature $feature): bool => ! in_array($feature, $included, true)),
            )),
            canSubmit: $blocker === null,
            blocker: $blocker,
            latestOrder: $latestOrder === null ? null : [
                'amountLabel' => LydAmount::format((int) $latestOrder->amount),
                'status' => $latestOrder->status->value,
                'submittedAt' => $latestOrder->created_at->setTimezone($event->timezone)->toIso8601String(),
                'reviewedAt' => $latestOrder->reviewed_at?->setTimezone($event->timezone)->toIso8601String(),
            ],
            rejectionMessage: $state === 'rejected' ? self::rejectionMessage($latestOrder) : null,
            freeOffer: $eligibility->stateBlocker($event, $openOrder) === null ? $offers?->forEvent($event) : null,
            paidByOffer: $state === 'paid' && $latestOrder?->gateway === PaymentGateway::FreeOffer,
            transferReference: TransferReference::forEvent($event),
            reviewWindowHours: $reviewWindowHours,
            contactPhone: $contactPhone,
            rsvpEnabled: in_array(TemplateFeature::Rsvp, $included, true),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'state' => $this->state,
            'priceLabel' => $this->priceLabel,
            'bankAccounts' => $this->bankAccounts,
            'includedFeatures' => $this->includedFeatures,
            'lockedFeatures' => $this->lockedFeatures,
            'canSubmit' => $this->canSubmit,
            'blocker' => $this->blocker,
            'latestOrder' => $this->latestOrder,
            'rejectionMessage' => $this->rejectionMessage,
            'freeOffer' => $this->freeOffer,
            'paidByOffer' => $this->paidByOffer,
            'transferReference' => $this->transferReference,
            'reviewWindowHours' => $this->reviewWindowHours,
            'contactPhone' => $this->contactPhone,
            'rsvpEnabled' => $this->rsvpEnabled,
        ];
    }

    private static function rejectionMessage(?Order $order): string
    {
        $reason = $order?->failure_code === null ? null : PaymentRejectionReason::tryFrom($order->failure_code);

        return $reason?->ownerMessage() ?? 'لم نتمكن من اعتماد القسيمة السابقة. تأكدي من التحويل وارفعي قسيمة جديدة واضحة.';
    }
}
