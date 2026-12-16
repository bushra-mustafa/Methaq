<?php

declare(strict_types=1);

namespace App\Domains\Events\Actions;

use App\Domains\Editor\Enums\TemplateFeature;
use App\Domains\Events\Enums\EventStatus;
use App\Domains\Events\Models\Event;
use App\Domains\Events\Services\EventPublishEligibility;
use App\Domains\Events\Services\InvitationAddress;
use App\Domains\Events\Services\PublishedSnapshotWriter;
use App\Domains\Payments\Services\EventEntitlements;
use App\Domains\Payments\Services\LydAmount;
use App\Domains\Payments\Services\ManualPaymentEligibility;
use App\Domains\Users\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** What the administrator's publish page shows: whether the draft can go live, whether it was paid, and what would be dropped. */
final class GetAdministratorPublishStateAction
{
    public function __construct(
        private readonly EventPublishEligibility $eligibility,
        private readonly EventEntitlements $entitlements,
        private readonly ManualPaymentEligibility $payments,
        private readonly PublishedSnapshotWriter $snapshots,
    ) {}

    /** @return array{published: bool, canPublish: bool, blocker: string|null, withoutPayment: bool, priceLabel: string|null, willRemove: list<string>, invitationUrl: string} */
    public function execute(User $admin, Event $event): array
    {
        Gate::forUser($admin)->authorize('administerDesign', $event);
        $event->loadMissing(['template', 'design']);

        $order = $event->is_paid ? $this->entitlements->completedOrder($event) : null;
        $blocker = $this->eligibility->administratorBlocker($event, $this->payments->openOrder($event));
        $priceMinor = $this->payments->priceMinor($event);
        $willRemove = [];

        if ($blocker === null && $event->design !== null) {
            try {
                $willRemove = array_map(
                    static fn (TemplateFeature $feature): string => $feature->getLabel(),
                    $this->snapshots->prepare($event, $event->design, $order)->removed,
                );
            } catch (ValidationException) {
                $blocker = 'التصميم يحتاج مراجعة قبل النشر.';
            }
        }

        return [
            'published' => $event->status === EventStatus::Published,
            'canPublish' => $blocker === null,
            'blocker' => $blocker,
            'withoutPayment' => $order === null,
            'priceLabel' => $priceMinor > 0 ? LydAmount::format($priceMinor) : null,
            'willRemove' => $willRemove,
            'invitationUrl' => InvitationAddress::url($event->subdomain),
        ];
    }
}
