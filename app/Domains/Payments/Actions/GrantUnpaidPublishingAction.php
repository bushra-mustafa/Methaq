<?php

declare(strict_types=1);

namespace App\Domains\Payments\Actions;

use App\Domains\Events\Models\Event;
use App\Domains\Payments\Enums\OrderStatus;
use App\Domains\Payments\Enums\PaymentGateway;
use App\Domains\Payments\Models\Order;
use App\Domains\Payments\Services\ManualPaymentEligibility;
use App\Domains\Users\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * An administrator settles an unpaid draft without a payment so it can be published. Like a free offer it becomes a
 * zero-amount completed order, so revenue stays untouched and the features follow the template's locks. The event row
 * must already be locked: PublishEventAsAdministratorAction calls this inside its transaction and audits the reason.
 */
final class GrantUnpaidPublishingAction
{
    public function __construct(private readonly ManualPaymentEligibility $eligibility) {}

    public function execute(User $admin, Event $lockedEvent, CarbonInterface $grantedAt): Order
    {
        Gate::forUser($admin)->authorize('administerDesign', $lockedEvent);

        return DB::transaction(function () use ($admin, $lockedEvent, $grantedAt): Order {
            $blocker = $this->eligibility->stateBlocker($lockedEvent, $this->eligibility->openOrder($lockedEvent, lockForUpdate: true));
            if ($blocker !== null) {
                throw ValidationException::withMessages(['publish' => $blocker]);
            }

            $order = new Order;
            $order->forceFill([
                'user_id' => $lockedEvent->user_id,
                'event_id' => $lockedEvent->getKey(),
                'amount' => 0,
                'currency' => $this->eligibility->currency(),
                'status' => OrderStatus::Completed,
                'gateway' => PaymentGateway::AdminGrant,
                'transaction_id' => 'admin-grant-'.$lockedEvent->getKey(),
                'idempotency_key' => Str::uuid()->toString(),
                'completed_at' => $grantedAt,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => $grantedAt,
                'entitlements' => $this->eligibility->entitlements($lockedEvent),
            ])->save();
            $lockedEvent->forceFill(['is_paid' => true, 'paid_at' => $grantedAt])->save();

            return $order;
        });
    }
}
