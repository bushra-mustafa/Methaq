<?php

declare(strict_types=1);

namespace App\Domains\Editor\Actions;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Editor\Models\Template;
use App\Domains\Editor\Services\LibraryTemplateWriter;
use App\Domains\Events\Enums\EventCategory;
use App\Domains\Events\Models\Event;
use App\Domains\Users\Enums\AuditAction;
use App\Domains\Users\Enums\AuditSubjectType;
use App\Domains\Users\Models\User;
use App\Domains\Users\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * An administrator copies a customer's saved draft (canvas, palette and scene) into a new library template.
 * The template starts hidden and unpriced with the placeholder preview, so the customer's names and date are
 * never shown before the administrator replaces them in the studio, saves a preview, prices and activates it.
 * The event and its design are not changed. The copy is audited with the source event.
 */
final class CreateTemplateFromEventAction
{
    public function __construct(
        private readonly LibraryTemplateWriter $templates,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $actor, Event $event, string $name, EventCategory $category): Template
    {
        Gate::forUser($actor)->authorize('create', Template::class);
        Gate::forUser($actor)->authorize('administerDesign', $event);

        return DB::transaction(function () use ($actor, $event, $name, $category): Template {
            $design = EventDesign::query()->where('event_id', $event->getKey())->sharedLock()->first();
            if (! $design instanceof EventDesign) {
                throw new RuntimeException('The event design is unavailable.');
            }

            $template = $this->templates->createHidden($name, $category, [
                'design_json' => $design->design_json,
                'palette_json' => $design->palette_json,
                'scene_json' => $design->scene_json,
                'schema_version' => $design->schema_version,
            ]);

            $this->auditLogger->record(
                actor: $actor,
                action: AuditAction::TemplateCreatedFromEvent,
                subjectType: AuditSubjectType::Template,
                subjectId: (int) $template->getKey(),
                reason: null,
                metadata: [
                    'name' => $template->name,
                    'category' => $category->value,
                    'eventId' => (int) $event->getKey(),
                    'ownerId' => $event->user_id,
                    'revision' => $design->revision,
                ],
            );

            return $template;
        });
    }
}
