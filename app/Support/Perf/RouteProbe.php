<?php

namespace App\Support\Perf;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * یک صفحه را مثل یک بازدیدکننده‌ی مهمان (GET) درون همین پردازش اجرا می‌کند و کوئری‌هایش را می‌شمارد.
 * فقط می‌خواند؛ هیچ داده‌ای نمی‌نویسد (سشن روی array می‌ماند).
 */
class RouteProbe
{
    /** حداقل تکرار یک کوئری یکسان برای اینکه مشکوک به N+1 حساب شود. */
    public const DUPLICATE_THRESHOLD = 4;

    /** کوئری‌های کندتر از این (میلی‌ثانیه) در گزارش «کند» می‌آیند. */
    public const SLOW_MS = 5.0;

    /**
     * @return array{
     *     status: int,
     *     queries: int,
     *     sql_ms: float,
     *     total_ms: float,
     *     kb: float,
     *     duplicates: list<array{sql: string, count: int}>,
     *     slow: list<array{sql: string, ms: float, bindings: array<int, mixed>}>
     * }
     */
    public function run(string $uri, int $runs = 2): array
    {
        // اجرای اول بوت و کامپایل‌های سرد را می‌گیرد؛ آخرین اجرا (گرم) گزارش می‌شود.
        $result = [];

        for ($i = 0; $i < max(1, $runs); $i++) {
            $result = $this->once($uri);
        }

        return $result;
    }

    private function once(string $uri): array
    {
        config(['session.driver' => 'array']);
        app('session')->forgetDrivers();

        $kernel = app(Kernel::class);
        $request = Request::create($uri, 'GET');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $start = hrtime(true);
        $response = $kernel->handle($request);
        $totalMs = (hrtime(true) - $start) / 1e6;

        $log = DB::getQueryLog();
        DB::disableQueryLog();
        DB::flushQueryLog();

        $kernel->terminate($request, $response);

        return [
            'status' => $response->getStatusCode(),
            'queries' => count($log),
            'sql_ms' => round(array_sum(array_column($log, 'time')), 1),
            'total_ms' => round($totalMs, 1),
            'kb' => round(strlen((string) $response->getContent()) / 1024, 1),
            'duplicates' => $this->duplicates($log),
            'slow' => $this->slow($log),
        ];
    }

    /**
     * کوئری‌های یکسان (با ? به‌جای مقدارها) که چند بار اجرا شده‌اند.
     *
     * @param  list<array{query: string, bindings: array<int, mixed>, time: float}>  $log
     * @return list<array{sql: string, count: int}>
     */
    private function duplicates(array $log): array
    {
        $groups = [];

        foreach ($log as $entry) {
            $groups[$entry['query']] = ($groups[$entry['query']] ?? 0) + 1;
        }

        arsort($groups);

        $result = [];

        foreach ($groups as $sql => $count) {
            if ($count >= self::DUPLICATE_THRESHOLD) {
                $result[] = ['sql' => (string) $sql, 'count' => $count];
            }
        }

        return array_slice($result, 0, 3);
    }

    /**
     * @param  list<array{query: string, bindings: array<int, mixed>, time: float}>  $log
     * @return list<array{sql: string, ms: float, bindings: array<int, mixed>}>
     */
    private function slow(array $log): array
    {
        usort($log, fn (array $a, array $b): int => $b['time'] <=> $a['time']);

        $slow = [];

        foreach (array_slice($log, 0, 2) as $entry) {
            if ($entry['time'] >= self::SLOW_MS) {
                $slow[] = ['sql' => $entry['query'], 'ms' => round($entry['time'], 1), 'bindings' => $entry['bindings']];
            }
        }

        return $slow;
    }
}
