<?php

declare(strict_types=1);

namespace App\Domains\Editor\Actions;

use App\Domains\Editor\DTOs\LibraryTemplateData;
use App\Domains\Editor\Models\Template;
use Illuminate\Database\Eloquent\Builder;

/** Templates the admin chose to feature on the home page. */
final class ListFeaturedTemplatesAction
{
    public const LIMIT = 6;

    /** @return list<array<string, mixed>> */
    public function execute(): array
    {
        return $this->query()
            ->with(['assets' => static fn ($query) => $query->where('template_assets.is_active', true)->orderByPivot('sort_order')])
            ->get()
            ->map(static fn (Template $template): array => LibraryTemplateData::fromModel($template)->toArray())
            ->values()
            ->all();
    }

    /** @return list<int> The templates the home page really shows: featured ones past the limit wait behind them. */
    public function ids(): array
    {
        return $this->query()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
    }

    /** @return Builder<Template> */
    private function query(): Builder
    {
        return Template::query()
            ->where('is_active', true)
            ->where('is_featured', true)
            ->libraryOrder()
            ->limit(self::LIMIT);
    }
}
