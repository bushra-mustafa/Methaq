<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Editor\Models\Template;
use App\Domains\Events\Enums\EventCategory;
use App\Domains\Events\Enums\EventStatus;
use App\Domains\Events\Models\Event;
use App\Domains\Events\Services\InvitationExpiry;
use App\Domains\Payments\Models\Order;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\TemplateLibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class EventDetailsManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Event integration tests require the isolated MySQL test database.');
        }

        if (! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new \RuntimeException('Refusing to refresh a database without the _test suffix.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-01 00:00:00 UTC'));
        config(['methaq.invitation_grace_days' => 2]);
    }

    public function test_owner_updates_the_title_date_expiry_and_card_date_of_a_draft(): void
    {
        $owner = User::factory()->create();
        $event = $this->draftWithDate($owner);
        $subdomain = $event->subdomain;

        $this->actingAs($owner)
            ->patch("/app/events/{$event->getKey()}/details", [
                'title' => '  حفل سارة وعمر  ',
                'event_date' => '2027-03-05T12:00',
            ])
            ->assertRedirect(route('app.events.show', $event))
            ->assertSessionHas('status', 'event-details-updated');

        $event->refresh();
        $design = EventDesign::query()->where('event_id', $event->getKey())->sole();

        $this->assertSame('حفل سارة وعمر', $event->title);
        $this->assertSame($subdomain, $event->subdomain);
        $this->assertSame('2027-03-05 12:00', $event->event_date->setTimezone('Africa/Tripoli')->format('Y-m-d H:i'));
        $this->assertTrue($event->expires_at->equalTo(CarbonImmutable::parse('2027-03-07 22:00:00', 'UTC')));
        $this->assertTrue($event->expires_at->equalTo(app(InvitationExpiry::class)->expiresAt(CarbonImmutable::parse('2027-03-05 12:00', 'Africa/Tripoli'))));
        $this->assertSame('05 / 3', $design->design_json['layers'][0]['content']);
        $this->assertSame('السبت · السابعة مساءً', $design->design_json['layers'][1]['content']);
        $this->assertSame('05 / 3', $design->scene_json['cover']['dateLabel']);
        $this->assertSame('فرحة', $design->scene_json['cover']['heading']);
        $this->assertSame(5, $design->revision);
    }

    public function test_title_and_date_are_validated(): void
    {
        $owner = User::factory()->create();
        $event = $this->draftWithDate($owner);
        $url = "/app/events/{$event->getKey()}/details";
        $horizon = now()->addYears((int) config('methaq.limits.max_event_years_ahead') + 1)->format('Y-m-d\TH:i');

        $this->actingAs($owner)->patch($url, ['title' => '   ', 'event_date' => '2027-03-05T12:00'])->assertSessionHasErrors('title');
        $this->actingAs($owner)->patch($url, ['title' => str_repeat('ح', 201), 'event_date' => '2027-03-05T12:00'])->assertSessionHasErrors('title');
        $this->actingAs($owner)->patch($url, ['title' => 'حفل', 'event_date' => '2026-09-30T12:00'])->assertSessionHasErrors('event_date');
        $this->actingAs($owner)->patch($url, ['title' => 'حفل', 'event_date' => $horizon])->assertSessionHasErrors('event_date');
        $this->actingAs($owner)->patch($url, ['title' => 'حفل', 'event_date' => '2027-02-30T12:00'])->assertSessionHasErrors('event_date');

        $event->refresh();
        $this->assertSame('حفل قديم', $event->title);
        $this->assertSame(4, EventDesign::query()->where('event_id', $event->getKey())->sole()->revision);
    }

    public function test_details_cannot_change_once_the_event_is_paid_published_or_has_a_pending_order(): void
    {
        $owner = User::factory()->create();

        $paid = $this->draftWithDate($owner, ['is_paid' => true, 'paid_at' => now()]);
        $published = $this->draftWithDate($owner, ['status' => EventStatus::Published, 'is_paid' => true, 'paid_at' => now(), 'published_at' => now()]);
        $pending = $this->draftWithDate($owner);
        Order::factory()->manualTransfer()->create(['event_id' => $pending->getKey(), 'user_id' => $owner->getKey(), 'status' => 'pending']);

        foreach ([$paid, $published, $pending] as $event) {
            $this->actingAs($owner)
                ->patch("/app/events/{$event->getKey()}/details", ['title' => 'عنوان جديد', 'event_date' => '2027-03-05T12:00'])
                ->assertForbidden();
            $this->assertSame('حفل قديم', $event->refresh()->title);
        }
    }

    public function test_owner_renames_a_draft_after_payment_without_changing_anything_else(): void
    {
        $owner = User::factory()->create();
        $paid = $this->draftWithDate($owner, ['is_paid' => true, 'paid_at' => now()]);
        $pending = $this->draftWithDate($owner);
        Order::factory()->manualTransfer()->create(['event_id' => $pending->getKey(), 'user_id' => $owner->getKey(), 'status' => 'pending']);

        foreach ([$paid, $pending] as $event) {
            $eventDate = $event->event_date;
            $this->actingAs($owner)->from("/app/events/{$event->getKey()}/presentation")
                ->patch("/app/events/{$event->getKey()}/title", ['title' => '  زفاف سراج وسجى  ', 'event_date' => '2027-03-05T12:00'])
                ->assertSessionHasNoErrors()
                ->assertRedirect("/app/events/{$event->getKey()}/presentation");

            $event->refresh();
            $this->assertSame('زفاف سراج وسجى', $event->title);
            $this->assertTrue($event->event_date->equalTo($eventDate));
            $this->assertSame(4, EventDesign::query()->where('event_id', $event->getKey())->sole()->revision);
        }

        $this->patch("/app/events/{$paid->getKey()}/title", ['title' => '   '])->assertSessionHasErrors('title');
        $this->patch("/app/events/{$paid->getKey()}/title", ['title' => str_repeat('ح', 201)])->assertSessionHasErrors('title');
        $this->assertSame('زفاف سراج وسجى', $paid->refresh()->title);
    }

    public function test_published_titles_and_other_owners_drafts_cannot_be_renamed(): void
    {
        $owner = User::factory()->create();
        $published = $this->draftWithDate($owner, ['status' => EventStatus::Published, 'is_paid' => true, 'paid_at' => now(), 'published_at' => now()]);
        $draft = $this->draftWithDate($owner);

        $this->actingAs($owner)->patch("/app/events/{$published->getKey()}/title", ['title' => 'جديد'])->assertForbidden();
        $this->actingAs(User::factory()->create())->patch("/app/events/{$draft->getKey()}/title", ['title' => 'جديد'])->assertForbidden();

        $this->assertSame('حفل قديم', $published->refresh()->title);
        $this->assertSame('حفل قديم', $draft->refresh()->title);
    }

    public function test_another_user_and_an_administrator_cannot_change_someone_elses_event(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $event = $this->draftWithDate($owner);

        $this->actingAs($other)->patch("/app/events/{$event->getKey()}/details", ['title' => 'عنوان', 'event_date' => '2027-03-05T12:00'])->assertForbidden();
        $this->actingAs($admin)->patch("/app/events/{$event->getKey()}/details", ['title' => 'عنوان', 'event_date' => '2027-03-05T12:00'])->assertForbidden();

        $this->assertSame('حفل قديم', $event->refresh()->title);
    }

    public function test_event_page_offers_editing_only_to_the_owner_of_an_unpaid_draft(): void
    {
        $owner = User::factory()->create();
        $draft = $this->draftWithDate($owner);
        $paid = $this->draftWithDate($owner, ['is_paid' => true, 'paid_at' => now()]);

        $this->actingAs($owner)->withoutVite()->get("/app/events/{$draft->getKey()}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('App/Events/Show', false)
                ->where('canEditDetails', true)
                ->where('canDelete', true));

        $this->actingAs($owner)->withoutVite()->get("/app/events/{$paid->getKey()}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('canEditDetails', false)
                ->where('canRename', true)
                ->where('canDelete', false));
    }

    public function test_new_draft_takes_the_event_date_into_its_card_at_revision_one(): void
    {
        $this->seed(TemplateLibrarySeeder::class);
        Template::query()->update(['price_minor' => 25_000]);
        $owner = User::factory()->create();
        $template = Template::query()->where('slug', 'ivory-tale')->sole();

        $this->actingAs($owner)->post('/app/events', [
            'title' => 'حفل زفاف',
            'category' => EventCategory::Wedding->value,
            'template_id' => $template->getKey(),
            'event_date' => '2027-03-05T12:00',
            'timezone' => 'Africa/Tripoli',
        ])->assertSessionHasNoErrors();

        $event = Event::query()->sole();
        $design = EventDesign::query()->where('event_id', $event->getKey())->sole();
        $dateLayer = collect($design->design_json['layers'])->firstWhere('id', 'date');

        $this->assertSame('05 / 03 / 2027', $dateLayer['content']);
        $this->assertSame('Africa/Tripoli', $event->timezone);
        $this->assertSame(1, $design->revision);
    }

    private function draftWithDate(User $owner, array $overrides = []): Event
    {
        $eventDate = CarbonImmutable::parse('2027-02-10 19:00', 'Africa/Tripoli')->setTimezone('UTC');
        $event = Event::factory()->create(array_merge([
            'user_id' => $owner->getKey(),
            'title' => 'حفل قديم',
            'status' => EventStatus::Draft,
            'is_paid' => false,
            'event_date' => $eventDate,
            'expires_at' => app(InvitationExpiry::class)->expiresAt(CarbonImmutable::parse('2027-02-10 19:00', 'Africa/Tripoli')),
        ], $overrides));

        EventDesign::factory()->create([
            'event_id' => $event->getKey(),
            'design_json' => [
                'schemaVersion' => 1,
                'layers' => [
                    ['id' => 'date', 'type' => 'text', 'content' => '18 / 9'],
                    ['id' => 'details', 'type' => 'text', 'content' => 'السبت · السابعة مساءً'],
                ],
            ],
            'scene_json' => ['cover' => ['heading' => 'فرحة', 'dateLabel' => '18 / 9']],
            'revision' => 4,
        ]);

        return $event;
    }
}
