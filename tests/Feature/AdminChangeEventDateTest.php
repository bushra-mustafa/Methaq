<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Editor\Models\EventDesign;
use App\Domains\Editor\Services\BlankDesignFactory;
use App\Domains\Events\Actions\ChangeEventDateAsAdministratorAction;
use App\Domains\Events\Enums\EventStatus;
use App\Domains\Events\Models\Event;
use App\Domains\Users\Enums\AuditAction;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Tests\TestCase;

final class AdminChangeEventDateTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Event date tests require the isolated MySQL test database.');
        }

        if (! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new \RuntimeException('Refusing to refresh a database without the _test suffix.');
        }
    }

    public function test_an_administrator_moves_the_date_recomputes_expiry_and_audits_the_change(): void
    {
        $event = $this->draftWithDesign();
        $new = CarbonImmutable::parse('2027-03-26 20:00', 'Africa/Tripoli');

        $needsRefresh = app(ChangeEventDateAsAdministratorAction::class)->execute($this->administrator(), $event, $new, 'تأجيل بطلب العميل');

        $this->assertFalse($needsRefresh);
        $event->refresh();
        $this->assertSame('2027-03-26 20:00', $event->event_date->setTimezone('Africa/Tripoli')->format('Y-m-d H:i'));
        $this->assertSame('2027-03-29 00:00', $event->expires_at->setTimezone('Africa/Tripoli')->format('Y-m-d H:i'));
        $this->assertSame(2, EventDesign::query()->where('event_id', $event->getKey())->value('revision'));
        $this->assertDatabaseHas('audit_logs', ['action' => AuditAction::EventDateChangedByAdmin->value, 'subject_id' => $event->getKey(), 'reason' => 'تأجيل بطلب العميل']);
    }

    public function test_a_published_event_reports_that_its_invitation_needs_a_refresh(): void
    {
        $event = $this->draftWithDesign();
        $event->forceFill(['status' => EventStatus::Published, 'is_paid' => true, 'paid_at' => now(), 'published_at' => now()])->save();

        $needsRefresh = app(ChangeEventDateAsAdministratorAction::class)->execute($this->administrator(), $event, CarbonImmutable::parse('2027-04-01 20:00', 'Africa/Tripoli'), 'تأجيل');

        $this->assertTrue($needsRefresh);
    }

    public function test_an_expired_event_is_refused(): void
    {
        $event = $this->draftWithDesign();
        $event->forceFill(['status' => EventStatus::Expired])->save();

        $this->expectException(ValidationException::class);
        app(ChangeEventDateAsAdministratorAction::class)->execute($this->administrator(), $event, CarbonImmutable::parse('2027-04-01 20:00', 'Africa/Tripoli'), 'تأجيل');
    }

    public function test_an_owner_without_administrator_rights_cannot_move_the_date(): void
    {
        $event = $this->draftWithDesign();

        $this->expectException(AuthorizationException::class);
        app(ChangeEventDateAsAdministratorAction::class)->execute($event->user, $event, CarbonImmutable::parse('2027-04-01 20:00', 'Africa/Tripoli'), 'تأجيل');
    }

    private function draftWithDesign(): Event
    {
        $event = Event::factory()->create(['subdomain' => 'admin-date-'.random_int(1000, 9999)]);
        EventDesign::query()->forceCreate(['event_id' => $event->getKey(), ...app(BlankDesignFactory::class)->make()->toStorageColumns(), 'revision' => 1]);

        return $event->fresh(['user', 'design']);
    }

    private function administrator(): User
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        app(EnableTwoFactorAuthentication::class)($admin);
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();

        return $admin->fresh();
    }
}
