<?php

declare(strict_types=1);

namespace App\Domains\Events\Actions;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Editor\Services\EventDateTextRewriter;
use App\Domains\Events\Models\Event;
use App\Domains\Events\Services\InvitationExpiry;
use App\Domains\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateEventDetailsAction
{
    public function __construct(
        private readonly EventDateTextRewriter $dateText,
        private readonly InvitationExpiry $expiry,
    ) {}

    /** The subdomain never changes; the design revision advances so an open editor cannot overwrite the new date. */
    public function execute(User $owner, Event $event, string $title, CarbonImmutable $eventDate): Event
    {
        Gate::forUser($owner)->authorize('updateDetails', $event);

        return DB::transaction(function () use ($owner, $event, $title, $eventDate): Event {
            $locked = Event::query()->whereKey($event->getKey())->lockForUpdate()->sole();
            Gate::forUser($owner)->authorize('updateDetails', $locked);

            $design = EventDesign::query()->where('event_id', $locked->getKey())->lockForUpdate()->sole();
            $rewritten = $this->dateText->rewrite($design->design_json, $design->scene_json, $eventDate);

            $locked->forceFill([
                'title' => $title,
                'event_date' => $eventDate->setTimezone('UTC'),
                'expires_at' => $this->expiry->expiresAt($eventDate),
            ])->save();

            $design->forceFill([
                'design_json' => $rewritten['design_json'],
                'scene_json' => $rewritten['scene_json'],
                'revision' => $design->revision + 1,
            ])->save();

            return $locked->setRelation('design', $design);
        });
    }
}
