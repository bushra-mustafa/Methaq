<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domains\Events\Actions\UpdateEventDetailsAction;
use App\Domains\Events\Models\Event;
use App\Domains\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Events\UpdateEventDetailsRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateEventDetailsController extends Controller
{
    public function __invoke(UpdateEventDetailsRequest $request, Event $event, UpdateEventDetailsAction $updateDetails): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);

        $updateDetails->execute($owner, $event, (string) $request->validated('title'), $request->eventDate());

        return redirect()->route('app.events.show', $event)->with('status', 'event-details-updated');
    }
}
