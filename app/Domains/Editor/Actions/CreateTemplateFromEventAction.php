<?php

declare(strict_types=1);

namespace App\Domains\Editor\Actions;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Editor\Models\Template;
use App\Domains\Editor\Services\DesignAssetReferenceValidator;
use App\Domains\Events\Enums\EventCategory;
use App\Domains\Events\Models\Event;
use App\Domains\Users\Enums\AuditAction;
use App\Domains\Users\Enums\AuditSubjectType;
use App\Domains\Users\Models\User;
use App\Domains\Users\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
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
        private readonly DesignAssetReferenceValidator $assetValidator,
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

            $template = Template::query()->forceCreate([
                'slug' => 'studio-'.Str::lower(Str::random(10)),
                'name' => trim($name),
                'category' => $category,
                'thumbnail_path' => CreateTemplateAction::PLACEHOLDER_PREVIEW,
                'default_design_json' => $design->design_json,
                'default_scene_json' => $design->scene_json,
                'default_palette_json' => $design->palette_json,
                'schema_version' => $design->schema_version,
                'design_revision' => 1,
                'is_active' => false,
                'is_featured' => false,
                'price_minor' => 0,
                'sort_order' => ((int) Template::query()->max('sort_order')) + 1,
            ]);

            $referenced = $this->assetValidator->idsFromJson($design->design_json, $design->scene_json);
            $template->assets()->sync(collect($referenced)->values()->mapWithKeys(static fn (int $id, int $index): array => [$id => ['sort_order' => $index]])->all());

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
