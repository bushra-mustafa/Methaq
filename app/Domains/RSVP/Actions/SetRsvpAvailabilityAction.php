<?php

declare(strict_types=1);

namespace App\Domains\RSVP\Actions;

use App\Domains\Events\Models\Event;
use App\Domains\Users\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Opens or closes guest replies at any time, before or after publishing. Replies already received are kept,
 * and the paid entitlement still decides whether the invitation may collect replies at all.
 */
final class SetRsvpAvailabilityAction
{
    public function execute(User $owner, Event $event, bool $enabled): void
    {
        Gate::forUser($owner)->authorize('update', $event);

        $event->forceFill(['rsvp_enabled' => $enabled])->save();
    }
}
