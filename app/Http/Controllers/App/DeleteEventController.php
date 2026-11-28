<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domains\Events\Actions\DeleteEventAction;
use App\Domains\Events\Models\Event;
use App\Domains\Users\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DeleteEventController extends Controller
{
    public function __invoke(Request $request, Event $event, DeleteEventAction $deleteEvent): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);

        $deleteEvent->execute($owner, $event);

        return redirect()->route('app.dashboard')->with('status', 'event-deleted');
    }
}
