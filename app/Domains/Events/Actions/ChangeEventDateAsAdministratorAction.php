<?php

declare(strict_types=1);

namespace App\Domains\Events\Actions;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Editor\Services\EventDateTextRewriter;
use App\Domains\Events\Enums\EventStatus;
use App\Domains\Events\Models\Event;
use App\Domains\Events\Services\InvitationExpiry;
use App\Domains\Users\Enums\AuditAction;
use App\Domains\Users\Enums\AuditSubjectType;
use App\Domains\Users\Models\User;
use App\Domains\Users\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Administrators move a customer's event date (postponements). Expiry is recomputed, the card's date text follows the
 * new date, and the change is audited. A live invitation keeps its published copy until it is refreshed from the studio.
 */
final class ChangeEventDateAsAdministratorAction
{
    public function __construct(
        private readonly EventDateTextRewriter $dateText,
        private readonly InvitationExpiry $expiry,
        private readonly AuditLogger $audit,
    ) {}

    /** @return bool true when the invitation is live and must be refreshed to show the new date */
    public function execute(User $administrator, Event $event, CarbonImmutable $eventDate, string $reason): bool
    {
        Gate::forUser($administrator)->authorize('administerDesign', $event);

        return DB::transaction(function () use ($administrator, $event, $eventDate, $reason): bool {
            $locked = Event::query()->whereKey($event->getKey())->lockForUpdate()->sole();

            if ($locked->status === EventStatus::Expired) {
                throw ValidationException::withMessages(['event_date' => 'انتهت صلاحية هذه الدعوة، فلا يُغيَّر موعدها.']);
            }

            $design = EventDesign::query()->where('event_id', $locked->getKey())->lockForUpdate()->sole();
            $rewritten = $this->dateText->rewrite($design->design_json, $design->scene_json, $eventDate);
            $previousDate = $locked->event_date->toIso8601String();

            $locked->forceFill([
                'event_date' => $eventDate->setTimezone('UTC'),
                'expires_at' => $this->expiry->expiresAt($eventDate),
            ])->save();

            $design->forceFill([
                'design_json' => $rewritten['design_json'],
                'scene_json' => $rewritten['scene_json'],
                'revision' => $design->revision + 1,
            ])->save();

            $this->audit->record(
                $administrator,
                AuditAction::EventDateChangedByAdmin,
                AuditSubjectType::Event,
                (int) $locked->getKey(),
                $reason,
                ['previous_event_date' => $previousDate, 'event_date' => $eventDate->setTimezone('UTC')->toIso8601String()],
            );

            return $locked->status === EventStatus::Published;
        });
    }
}
