<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domains\Events\Models\Event;
use App\Domains\RSVP\Actions\SetRsvpAvailabilityAction;
use App\Domains\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\RSVP\SetRsvpAvailabilityRequest;
use Illuminate\Http\RedirectResponse;

final class SetRsvpAvailabilityController extends Controller
{
    public function __invoke(SetRsvpAvailabilityRequest $request, Event $event, SetRsvpAvailabilityAction $setAvailability): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);

        $setAvailability->execute($owner, $event, $request->boolean('enabled'));

        return back(fallback: route('app.events.rsvps', $event));
    }
}
