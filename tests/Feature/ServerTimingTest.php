<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ServerTimingTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Server-Timing tests require the isolated MySQL test database.');
        }

        if (! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new \RuntimeException('Refusing to refresh a database without the _test suffix.');
        }
    }

    public function test_no_server_timing_header_by_default(): void
    {
        config(['methaq.server_timing.enabled' => false]);

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertHeaderMissing('Server-Timing');
    }

    public function test_server_timing_header_reports_app_and_database_time_when_enabled(): void
    {
        config(['methaq.server_timing.enabled' => true]);

        $response = $this->withoutVite()
            ->get('/')
            ->assertOk();

        $this->assertMatchesRegularExpression(
            '/^app;dur=\d+\.\d, db;dur=\d+\.\d;desc="\d+ queries"$/',
            (string) $response->headers->get('Server-Timing'),
        );
    }
}
