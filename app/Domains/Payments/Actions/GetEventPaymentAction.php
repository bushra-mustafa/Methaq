<?php

declare(strict_types=1);

namespace App\Domains\Payments\Actions;

use App\Domains\Events\Models\Event;
use App\Domains\Payments\DTOs\EventPaymentData;
use App\Domains\Payments\Services\FreeOffers;
use App\Domains\Payments\Services\ManualPaymentEligibility;
use App\Domains\Payments\Services\PaymentReviewSettings;
use App\Domains\Users\Enums\ContactIcon;
use App\Domains\Users\Models\User;
use App\Domains\Users\Services\ContactChannels;
use Illuminate\Support\Facades\Gate;

final class GetEventPaymentAction
{
    public function __construct(
        private readonly ManualPaymentEligibility $eligibility,
        private readonly FreeOffers $offers,
        private readonly PaymentReviewSettings $reviewSettings,
        private readonly ContactChannels $contactChannels,
    ) {}

    public function execute(User $owner, Event $event): EventPaymentData
    {
        Gate::forUser($owner)->authorize('view', $event);
        $event->loadMissing('template');

        $contactChannel = collect($this->contactChannels->active())
            ->first(fn (array $channel): bool => in_array($channel['icon'], [ContactIcon::Phone->value, ContactIcon::Whatsapp->value], true));

        return EventPaymentData::fromEvent(
            $event,
            $this->eligibility,
            $this->offers,
            $this->reviewSettings->hours(),
            $contactChannel['url'] ?? null,
        );
    }
}
