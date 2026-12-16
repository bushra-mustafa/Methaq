<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Events\Actions\PublishEventAsAdministratorAction;
use App\Domains\Events\Models\Event;
use App\Domains\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Events\PublishEventAsAdministratorRequest;
use Illuminate\Http\RedirectResponse;

final class PublishEventAsAdministratorController extends Controller
{
    public function __invoke(PublishEventAsAdministratorRequest $request, Event $event, PublishEventAsAdministratorAction $publish): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof User, 401);

        $publish->execute($admin, $event, $request->render(), $request->expectedRevision(), $request->reason());

        return redirect()->route('app.studio.events.publish.show', $event)->with('status', 'invitation-published');
    }
}
