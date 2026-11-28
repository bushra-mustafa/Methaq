<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Temporary measurement aid: adds a Server-Timing header with the total request time and the summed
 * database time. Does nothing unless `methaq.server_timing.enabled` is on. Queries that run before
 * this middleware (session, authentication) are not counted in the database figure.
 */
final class AddServerTiming
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('methaq.server_timing.enabled')) {
            return $next($request);
        }

        $databaseMilliseconds = 0.0;
        $queryCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$databaseMilliseconds, &$queryCount): void {
            $databaseMilliseconds += $query->time;
            $queryCount++;
        });

        $response = $next($request);

        $startedAt = defined('LARAVEL_START') ? (float) LARAVEL_START : microtime(true);
        $appMilliseconds = (microtime(true) - $startedAt) * 1000;

        $response->headers->set('Server-Timing', sprintf(
            'app;dur=%.1f, db;dur=%.1f;desc="%d queries"',
            $appMilliseconds,
            $databaseMilliseconds,
            $queryCount,
        ));

        return $response;
    }
}
