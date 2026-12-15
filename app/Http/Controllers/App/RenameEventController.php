<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domains\Events\Actions\RenameEventAction;
use App\Domains\Events\Models\Event;
use App\Domains\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Events\RenameEventRequest;
use Illuminate\Http\RedirectResponse;

final class RenameEventController extends Controller
{
    public function __invoke(RenameEventRequest $request, Event $event, RenameEventAction $rename): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);

        $rename->execute($owner, $event, (string) $request->validated('title'));

        return back(fallback: route('app.events.show', $event));
    }
}
