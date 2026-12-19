<?php

declare(strict_types=1);

namespace App\Domains\Editor\Services;

use App\Domains\Editor\Models\Template;
use App\Domains\Events\Enums\EventCategory;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The one place that starts a library template and links it to the library assets its design uses.
 * A new template is hidden, unpriced and shows the placeholder preview until an administrator finishes it,
 * whether it starts from the blank card or from a customer's design. Callers authorize, audit and own the transaction.
 */
final class LibraryTemplateWriter
{
    public const PLACEHOLDER_PREVIEW = 'editor/previews/templates/blank-template.png';

    public const NAME_MAX_LENGTH = 120;

    public function __construct(private readonly DesignAssetReferenceValidator $assetValidator) {}

    /** @param array{design_json: array<string, mixed>, palette_json: array<string, mixed>, scene_json: array<string, mixed>, schema_version: int} $columns */
    public function createHidden(string $name, EventCategory $category, array $columns): Template
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw new InvalidArgumentException('A template name must have 1 to '.self::NAME_MAX_LENGTH.' characters.');
        }

        $template = Template::query()->forceCreate([
            'slug' => 'studio-'.Str::lower(Str::random(10)),
            'name' => $name,
            'category' => $category,
            'thumbnail_path' => self::PLACEHOLDER_PREVIEW,
            'default_design_json' => $columns['design_json'],
            'default_scene_json' => $columns['scene_json'],
            'default_palette_json' => $columns['palette_json'],
            'schema_version' => $columns['schema_version'],
            'design_revision' => 1,
            'is_active' => false,
            'is_featured' => false,
            'price_minor' => 0,
            'sort_order' => ((int) Template::query()->max('sort_order')) + 1,
        ]);
        $this->syncAssets($template);

        return $template;
    }

    /** Links the template to exactly the library assets its stored design and scene reference, in order of use. */
    public function syncAssets(Template $template): void
    {
        $referenced = $this->assetValidator->idsFromJson($template->default_design_json ?? [], $template->default_scene_json ?? []);
        $template->assets()->sync(
            collect($referenced)->values()->mapWithKeys(static fn (int $id, int $index): array => [$id => ['sort_order' => $index]])->all(),
        );
    }
}
