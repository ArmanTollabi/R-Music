<?php

namespace App\Services;

use App\Models\Song;
use App\Support\Persian;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * ثبت پخش و دانلود به‌صورت شمارنده‌ی روزانه.
 * پخش را کنترلر فقط بعد از شنیدن واقعی صدا می‌زند؛ این کلاس خودش زمان را اندازه نمی‌گیرد.
 * هیچ شناسه‌ی کاربر یا IPای نوشته نمی‌شود.
 */
class SongTraffic
{
    public const SOURCE_PLAY = 'play';

    public const SOURCE_RADIO = 'radio';

    /** @var list<string> */
    public const SOURCES = [self::SOURCE_PLAY, self::SOURCE_RADIO];

    public function recordPlay(Song $song, string $source): void
    {
        if (! $song->isPublished() || ! in_array($source, self::SOURCES, true) || ! $song->files()->exists()) {
            return;
        }

        $now = now(Persian::TIMEZONE);
        $radio = $source === self::SOURCE_RADIO ? 1 : 0;

        DB::transaction(function () use ($song, $now, $radio): void {
            $this->bump('song_daily_stats', [
                'song_id' => $song->getKey(),
                'day' => $now->toDateString(),
            ], [
                'plays' => $radio === 1 ? 0 : 1,
                'radio_plays' => $radio,
                'downloads' => 0,
            ]);

            $this->bump('listen_hour_stats', [
                'day' => $now->toDateString(),
                'hour' => (int) $now->format('G'),
            ], [
                'plays' => 1,
                'radio_plays' => $radio,
            ]);
        });
    }

    public function recordDownload(Song $song): void
    {
        if (! $song->isPublished()) {
            return;
        }

        $day = now(Persian::TIMEZONE)->toDateString();

        $this->bump('song_daily_stats', [
            'song_id' => $song->getKey(),
            'day' => $day,
        ], [
            'plays' => 0,
            'radio_plays' => 0,
            'downloads' => 1,
        ]);
    }

    /**
     * یک ردیف شمارنده می‌سازد یا همان ردیف را اتمی زیاد می‌کند.
     * دو درخواست همزمان: یکی insert می‌شود و دیگری به‌خاطر یکتا بودن، با جمع SQL به‌روز می‌شود.
     *
     * @param  array<string, int|string>  $keys
     * @param  array<string, int>  $deltas
     */
    private function bump(string $table, array $keys, array $deltas): void
    {
        $now = now();

        try {
            DB::table($table)->insert($keys + $deltas + [
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return;
        } catch (QueryException $exception) {
            if (! $this->isUniqueViolation($exception)) {
                throw $exception;
            }
        }

        $update = ['updated_at' => $now];

        foreach ($deltas as $column => $amount) {
            $amount = (int) $amount;

            if ($amount !== 0) {
                $update[$column] = DB::raw($column.' + '.$amount);
            }
        }

        $query = DB::table($table);

        foreach ($keys as $column => $value) {
            $query->where($column, $value);
        }

        $query->update($update);
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return $exception instanceof UniqueConstraintViolationException
            || (string) $exception->getCode() === '23000';
    }
}
