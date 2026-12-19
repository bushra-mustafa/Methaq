<?php

declare(strict_types=1);

namespace App\Domains\Editor\Actions;

use App\Domains\Editor\Models\Template;
use App\Domains\Editor\Services\BlankDesignFactory;
use App\Domains\Editor\Services\LibraryTemplateWriter;
use App\Domains\Events\Enums\EventCategory;
use App\Domains\Users\Enums\AuditAction;
use App\Domains\Users\Enums\AuditSubjectType;
use App\Domains\Users\Models\User;
use App\Domains\Users\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** An administrator starts a new library template from the blank card. It stays hidden until activated; unpriced templates accept price inquiries. */
final class CreateTemplateAction
{
    public function __construct(
        private readonly BlankDesignFactory $blankDesign,
        private readonly LibraryTemplateWriter $templates,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $actor, string $name, EventCategory $category): Template
    {
        Gate::forUser($actor)->authorize('create', Template::class);

        return DB::transaction(function () use ($actor, $name, $category): Template {
            $template = $this->templates->createHidden($name, $category, $this->blankDesign->make()->toStorageColumns());

            $this->auditLogger->record(
                actor: $actor,
                action: AuditAction::TemplateCreated,
                subjectType: AuditSubjectType::Template,
                subjectId: (int) $template->getKey(),
                reason: null,
                metadata: ['name' => $template->name, 'category' => $category->value],
            );

            return $template;
        });
    }
}
