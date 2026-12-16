<?php

declare(strict_types=1);

namespace App\Domains\Events\Actions;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Editor\Services\InvitationPng;
use App\Domains\Events\Enums\EventStatus;
use App\Domains\Events\Models\Event;
use App\Domains\Events\Services\EventPublishEligibility;
use App\Domains\Events\Services\InvitationExpiry;
use App\Domains\Events\Services\PublishedSnapshotWriter;
use App\Domains\Payments\Actions\GrantUnpaidPublishingAction;
use App\Domains\Payments\Services\EventEntitlements;
use App\Domains\Payments\Services\ManualPaymentEligibility;
use App\Domains\Users\Enums\AuditAction;
use App\Domains\Users\Enums\AuditSubjectType;
use App\Domains\Users\Models\User;
use App\Domains\Users\Services\AuditLogger;
use App\Domains\Users\Services\WhatsAppOutbox;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * An administrator publishes a customer's draft. The checks are the owner's (state, date, saved revision, real PNG,
 * locked features removed) except for payment: an unpaid event is published only with a written reason, and is settled
 * in the same transaction by a zero-amount order. Nothing is settled if publishing fails.
 */
final class PublishEventAsAdministratorAction
{
    public function __construct(
        private readonly EventPublishEligibility $eligibility,
        private readonly EventEntitlements $entitlements,
        private readonly ManualPaymentEligibility $payments,
        private readonly GrantUnpaidPublishingAction $grant,
        private readonly PublishedSnapshotWriter $snapshots,
        private readonly InvitationExpiry $expiry,
        private readonly InvitationPng $png,
        private readonly AuditLogger $auditLogger,
        private readonly WhatsAppOutbox $outbox,
    ) {}

    public function execute(User $admin, Event $event, UploadedFile $render, int $expectedRevision, ?string $reason): Event
    {
        Gate::forUser($admin)->authorize('administerDesign', $event);

        $storedPath = null;

        try {
            return DB::transaction(function () use ($admin, $event, $render, $expectedRevision, $reason, &$storedPath): Event {
                $lockedEvent = Event::query()->with('template')->lockForUpdate()->findOrFail($event->getKey());
                $blocker = $this->eligibility->administratorBlocker($lockedEvent, $this->payments->openOrder($lockedEvent, lockForUpdate: true));
                if ($blocker !== null) {
                    throw ValidationException::withMessages(['publish' => $blocker]);
                }

                $design = EventDesign::query()->where('event_id', $lockedEvent->getKey())->lockForUpdate()->first();
                if (! $design instanceof EventDesign) {
                    throw new RuntimeException('The event design is unavailable.');
                }
                if ($design->revision !== $expectedRevision) {
                    throw ValidationException::withMessages(['publish' => 'تغيّر التصميم منذ فتح هذه الصفحة. يُرجى تحديث الصفحة ومراجعة البطاقة ثم النشر.']);
                }

                $now = now();
                $reason = trim((string) $reason);
                $order = $lockedEvent->is_paid ? $this->entitlements->completedOrder($lockedEvent) : null;
                $withoutPayment = $order === null;
                if ($withoutPayment) {
                    if ($reason === '') {
                        throw ValidationException::withMessages(['reason' => 'سبب النشر بدون دفع مطلوب.']);
                    }
                    $order = $this->grant->execute($admin, $lockedEvent, $now);
                }

                $snapshot = $this->snapshots->prepare($lockedEvent, $design, $order);
                $storedPath = $this->snapshots->store($design, $snapshot, $this->png->normalise($render), $now);

                $lockedEvent->forceFill([
                    'status' => EventStatus::Published,
                    'published_at' => $now,
                    'expires_at' => $this->expiry->expiresAt(CarbonImmutable::instance($lockedEvent->event_date)),
                ])->save();

                $this->auditLogger->record(
                    actor: $admin,
                    action: AuditAction::EventPublishedByAdmin,
                    subjectType: AuditSubjectType::Event,
                    subjectId: (int) $lockedEvent->getKey(),
                    reason: $withoutPayment ? $reason : null,
                    metadata: [
                        'ownerId' => $lockedEvent->user_id,
                        'orderId' => (int) $order->getKey(),
                        'withoutPayment' => $withoutPayment,
                        'revision' => $design->revision,
                        ...$snapshot->auditMetadata(),
                    ],
                );

                $this->outbox->published($lockedEvent);

                return $lockedEvent;
            }, 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(PublishedSnapshotWriter::DISK)->delete($storedPath);
            }

            throw $exception;
        }
    }
}
