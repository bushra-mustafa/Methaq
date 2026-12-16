<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Events\Enums\EventStatus;
use App\Domains\Events\Models\Event;
use App\Domains\RSVP\Models\Rsvp;
use App\Domains\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class PublicInvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Public invitation integration tests require the isolated MySQL test database.');
        }

        if (! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new \RuntimeException('Refusing to refresh a database without the _test suffix.');
        }
    }

    public function test_only_a_live_published_invitation_is_available_on_its_subdomain(): void
    {
        $event = $this->publishedEvent();

        $this->withoutVite()
            ->get('http://'.$event->subdomain.'.'.config('methaq.invitation_domain').'/')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="http://'.$event->subdomain.'.'.config('methaq.invitation_domain').'/renders/invitations/'.$event->getKey().'.png">', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Guest/Show', false)
                ->where('event.title', $event->title)
                ->where('cardUrl', '/renders/invitations/'.$event->getKey().'.png')
                ->missing('document'));

        $draft = Event::factory()->create(['subdomain' => 'still-a-draft']);
        EventDesign::factory()->create(['event_id' => $draft->getKey()]);
        $this->get('http://'.$draft->subdomain.'.'.config('methaq.invitation_domain').'/')
            ->assertNotFound();
    }

    public function test_guest_can_submit_or_correct_their_rsvp_without_an_account(): void
    {
        $event = $this->publishedEvent();
        $host = $event->subdomain.'.'.config('methaq.invitation_domain');
        $token = 'f9e2c48a-dc0b-4a78-a441-6df84c7dc875';

        $payload = [
            'submission_token' => $token,
            'guest_name' => 'سارة محمد',
            'guest_phone' => '0910000000',
            'attending_status' => 'attending',
            'companions_count' => 2,
            'notes' => 'سعيدة بمشاركتكم.',
        ];

        $this->post('http://'.$host.'/rsvp', $payload)->assertRedirect();
        $this->assertDatabaseHas('rsvps', ['event_id' => $event->getKey(), 'submission_token' => $token, 'companions_count' => 2]);

        $this->post('http://'.$host.'/rsvp', array_replace($payload, [
            'attending_status' => 'declined',
            'companions_count' => 4,
        ]))->assertRedirect();

        $this->assertSame(1, Rsvp::query()->where('event_id', $event->getKey())->count());
        $this->assertDatabaseHas('rsvps', ['event_id' => $event->getKey(), 'submission_token' => $token, 'attending_status' => 'declined', 'companions_count' => 0]);
    }

    public function test_owner_can_close_and_reopen_replies_without_losing_earlier_ones(): void
    {
        $event = $this->publishedEvent();
        $guestUrl = 'http://'.$event->subdomain.'.'.config('methaq.invitation_domain');
        $toggle = route('app.events.rsvps.availability', $event);
        $payload = ['submission_token' => 'f9e2c48a-dc0b-4a78-a441-6df84c7dc875', 'guest_name' => 'سارة', 'attending_status' => 'attending', 'companions_count' => 1];

        $this->withoutVite()->get($guestUrl.'/')->assertInertia(fn (AssertableInertia $page) => $page->where('rsvpEnabled', true));
        $this->post($guestUrl.'/rsvp', $payload)->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->create())->patch($toggle, ['enabled' => false])->assertForbidden();
        $this->actingAs($event->user)->patch($toggle, ['enabled' => 'later'])->assertSessionHasErrors('enabled');
        $this->assertTrue($event->refresh()->acceptsRsvps());

        $this->patch($toggle, ['enabled' => false])->assertSessionHasNoErrors()->assertRedirect();
        $this->get($guestUrl.'/')->assertInertia(fn (AssertableInertia $page) => $page->where('rsvpEnabled', false));
        $this->post($guestUrl.'/rsvp', array_replace($payload, ['submission_token' => '0b6a4d1e-5f0f-4d6c-9f5e-0d5a8f3c2b11']))->assertSessionHasErrors('rsvp');
        $this->assertSame(1, Rsvp::query()->where('event_id', $event->getKey())->count());

        $this->patch($toggle, ['enabled' => true])->assertSessionHasNoErrors();
        $this->get($guestUrl.'/')->assertInertia(fn (AssertableInertia $page) => $page->where('rsvpEnabled', true));
    }

    private function publishedEvent(): Event
    {
        $event = Event::factory()->create([
            'subdomain' => 'sara-and-omar-2027',
            'status' => EventStatus::Published,
            'is_paid' => true,
            'paid_at' => now(),
            'published_at' => now(),
        ]);
        EventDesign::query()->forceCreate([
            'event_id' => $event->getKey(),
            'design_json' => ['width' => 1080, 'height' => 1920, 'layers' => []],
            'scene_json' => [],
            'palette_json' => [],
            'schema_version' => 1,
            'revision' => 1,
            'final_render_path' => 'renders/invitations/'.$event->getKey().'.png',
            'published_revision' => 1,
            'published_scene_json' => [],
            'published_palette_json' => [],
            'rendered_at' => now(),
        ]);

        return $event;
    }
}
