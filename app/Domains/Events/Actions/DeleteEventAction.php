<?php

declare(strict_types=1);

namespace App\Domains\Events\Actions;

use App\Domains\Events\Models\Event;
use App\Domains\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeleteEventAction
{
    /** Soft delete: the event leaves every owner and guest page, and its subdomain stays reserved. */
    public function execute(User $owner, Event $event): void
    {
        Gate::forUser($owner)->authorize('delete', $event);

        DB::transaction(function () use ($owner, $event): void {
            $locked = Event::query()->whereKey($event->getKey())->lockForUpdate()->sole();
            Gate::forUser($owner)->authorize('delete', $locked);

            $locked->delete();
        });
    }
}
