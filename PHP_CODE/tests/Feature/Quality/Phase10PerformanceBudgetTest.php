<?php

namespace Tests\Feature\Quality;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase10PerformanceBudgetTest extends TestCase
{
    public function test_zq_10_02_03_web_and_api_response_latency_and_query_budgets(): void
    {
        $targets = [
            ['method' => 'GET', 'uri' => '/login', 'headers' => [], 'maxMs' => 2500, 'maxQueries' => 20],
            ['method' => 'GET', 'uri' => '/api/v1/public/admissions/cycles', 'headers' => ['school-code' => 'TESTA001'], 'maxMs' => 1500, 'maxQueries' => 25],
            ['method' => 'GET', 'uri' => '/api/student/get-profile-data', 'headers' => [], 'maxMs' => 1000, 'maxQueries' => 10],
        ];

        foreach ($targets as $target) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $start = microtime(true);

            $response = $this->json($target['method'], $target['uri'], [], $target['headers']);

            $elapsedMs = (microtime(true) - $start) * 1000.0;
            $queryCount = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertLessThan(500, $response->getStatusCode(), "5xx on {$target['uri']}");
            $this->assertLessThanOrEqual(
                $target['maxMs'],
                $elapsedMs,
                sprintf('Latency budget exceeded on %s: %.1fms > %dms', $target['uri'], $elapsedMs, $target['maxMs'])
            );
            $this->assertLessThanOrEqual(
                $target['maxQueries'],
                $queryCount,
                sprintf('Query budget exceeded on %s: %d > %d', $target['uri'], $queryCount, $target['maxQueries'])
            );
        }
    }
}
