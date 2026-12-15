<?php

declare(strict_types=1);

namespace App\Domains\Events\Actions;

use App\Domains\Events\Models\Event;
use App\Domains\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Changes the title only: the date, the reserved address, the payment and the design revision stay as they are. */
final class RenameEventAction
{
    public function execute(User $owner, Event $event, string $title): void
    {
        DB::transaction(function () use ($owner, $event, $title): void {
            $locked = Event::query()->whereKey($event->getKey())->lockForUpdate()->sole();
            Gate::forUser($owner)->authorize('rename', $locked);

            $locked->forceFill(['title' => $title])->save();
        });
    }
}
