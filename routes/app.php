<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\PublishEventAsAdministratorController;
use App\Http\Controllers\Admin\RefreshPublishedInvitationController;
use App\Http\Controllers\Admin\SaveEventStudioDesignController;
use App\Http\Controllers\Admin\SaveTemplateDesignController;
use App\Http\Controllers\Admin\ShowEventDraftReviewController;
use App\Http\Controllers\Admin\ShowEventPublishController;
use App\Http\Controllers\Admin\ShowEventStudioController;
use App\Http\Controllers\Admin\ShowEventStudioPresentationController;
use App\Http\Controllers\Admin\ShowTemplateStudioController;
use App\Http\Controllers\Admin\ShowTemplateStudioPresentationController;
use App\Http\Controllers\Admin\StoreTemplateThumbnailController;
use App\Http\Controllers\App\ClaimFreeOfferController;
use App\Http\Controllers\App\CreateEventController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\DeleteEventController;
use App\Http\Controllers\App\EventEditorController;
use App\Http\Controllers\App\EventPaymentController;
use App\Http\Controllers\App\EventPresentationController;
use App\Http\Controllers\App\ExportEventRsvpsController;
use App\Http\Controllers\App\IvoryProposalController;
use App\Http\Controllers\App\ListSupportThreadsController;
use App\Http\Controllers\App\LogoutOtherSessionsController;
use App\Http\Controllers\App\PrepareInvitationController;
use App\Http\Controllers\App\ProfileController;
use App\Http\Controllers\App\PublishEventController;
use App\Http\Controllers\App\RenameEventController;
use App\Http\Controllers\App\ReplySupportThreadController;
use App\Http\Controllers\App\SaveEventDesignController;
use App\Http\Controllers\App\SaveProposalDraftController;
use App\Http\Controllers\App\SetRsvpAvailabilityController;
use App\Http\Controllers\App\ShowEventController;
use App\Http\Controllers\App\ShowEventRsvpsController;
use App\Http\Controllers\App\ShowSupportThreadController;
use App\Http\Controllers\App\StoreEventController;
use App\Http\Controllers\App\StoreSupportThreadController;
use App\Http\Controllers\App\SubmitPaymentReceiptController;
use App\Http\Controllers\App\UpdateEventDetailsController;
use App\Http\Controllers\App\WhatsAppVerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)
    ->name('dashboard');

Route::get('/proposals/ivory-wedding', IvoryProposalController::class)
    ->name('proposals.ivory');

Route::patch('/proposals/ivory-wedding', SaveProposalDraftController::class)
    ->name('proposals.ivory.update');

Route::get('/events/create', CreateEventController::class)
    ->name('events.create');

Route::post('/events', StoreEventController::class)
    ->name('events.store');

Route::get('/events/{event}', ShowEventController::class)
    ->whereNumber('event')
    ->name('events.show');

Route::get('/events/{event}/rsvps', ShowEventRsvpsController::class)
    ->whereNumber('event')
    ->name('events.rsvps');

Route::get('/events/{event}/rsvps/export', ExportEventRsvpsController::class)
    ->whereNumber('event')
    ->middleware('throttle:20,1')
    ->name('events.rsvps.export');

Route::get('/events/{event}/editor', EventEditorController::class)
    ->whereNumber('event')
    ->name('events.editor');

Route::get('/events/{event}/presentation', EventPresentationController::class)
    ->whereNumber('event')
    ->name('events.presentation');

Route::get('/events/{event}/payment', EventPaymentController::class)
    ->whereNumber('event')
    ->name('events.payment');

Route::post('/events/{event}/payment', SubmitPaymentReceiptController::class)
    ->whereNumber('event')
    ->middleware('throttle:6,1')
    ->name('events.payment.store');

Route::post('/events/{event}/free-offer', ClaimFreeOfferController::class)
    ->whereNumber('event')
    ->middleware('throttle:6,1')
    ->name('events.free-offer.claim');

Route::post('/events/{event}/publish', PublishEventController::class)
    ->whereNumber('event')
    ->middleware('throttle:6,1')
    ->name('events.publish');

Route::patch('/events/{event}/design', SaveEventDesignController::class)
    ->whereNumber('event')
    ->name('events.design.update');

Route::patch('/events/{event}/details', UpdateEventDetailsController::class)
    ->whereNumber('event')
    ->name('events.details.update');

Route::patch('/events/{event}/title', RenameEventController::class)
    ->whereNumber('event')
    ->name('events.title.update');

Route::patch('/events/{event}/rsvps/availability', SetRsvpAvailabilityController::class)
    ->whereNumber('event')
    ->name('events.rsvps.availability');

Route::delete('/events/{event}', DeleteEventController::class)
    ->whereNumber('event')
    ->name('events.destroy');

Route::get('/support', ListSupportThreadsController::class)->name('support.index');
Route::post('/support', StoreSupportThreadController::class)->middleware('throttle:6,1')->name('support.store');
Route::get('/support/{thread}', ShowSupportThreadController::class)->whereNumber('thread')->name('support.show');
Route::post('/support/{thread}/reply', ReplySupportThreadController::class)->whereNumber('thread')->middleware('throttle:20,1')->name('support.reply');

Route::get('/profile', ProfileController::class)
    ->name('profile');

Route::delete('/sessions/others', LogoutOtherSessionsController::class)
    ->name('sessions.destroy-others');

// Template studio: administrators design library templates in the same editor. The policy also
// requires confirmed two-factor authentication, exactly like the admin panel.
Route::prefix('studio/templates/{template}')->whereNumber('template')->group(function (): void {
    Route::get('/', ShowTemplateStudioController::class)->name('studio.templates.show');
    Route::get('/presentation', ShowTemplateStudioPresentationController::class)->name('studio.templates.presentation');
    Route::patch('/design', SaveTemplateDesignController::class)->name('studio.templates.design');
    Route::post('/thumbnail', StoreTemplateThumbnailController::class)->middleware('throttle:20,1')->name('studio.templates.thumbnail');
});

// Administrators read a customer's draft here, read-only. The policy needs an active admin with confirmed two-factor; every view is audited.
Route::get('/review/events/{event}', ShowEventDraftReviewController::class)->whereNumber('event')->name('review.events.show');

// Administrators edit a customer's design in the same editor, before or after publishing, and refresh a live invitation
// from the saved draft. They may also publish a draft from a short confirmation page, unpaid only with a written reason. Policy `administerDesign` (active admin with confirmed two-factor); every opening, save and refresh is audited.
Route::prefix('studio/events/{event}')->whereNumber('event')->group(function (): void {
    Route::get('/', ShowEventStudioController::class)->name('studio.events.show');
    Route::get('/presentation', ShowEventStudioPresentationController::class)->name('studio.events.presentation');
    Route::patch('/design', SaveEventStudioDesignController::class)->name('studio.events.design');
    Route::get('/publish', ShowEventPublishController::class)->name('studio.events.publish.show');
    Route::post('/publish', PublishEventAsAdministratorController::class)->middleware('throttle:6,1')->name('studio.events.publish');
    Route::post('/refresh', RefreshPublishedInvitationController::class)->middleware('throttle:6,1')->name('studio.events.refresh');
});

Route::post('/whatsapp/send-code', WhatsAppVerificationController::class.'@send')
    ->middleware('throttle:3,1')->name('whatsapp.send-code');
Route::post('/whatsapp/confirm', WhatsAppVerificationController::class.'@confirm')
    ->middleware('throttle:10,1')->name('whatsapp.confirm');
Route::post('/events/{event}/prepare', PrepareInvitationController::class)
    ->whereNumber('event')->middleware('throttle:6,1')->name('events.prepare');
