<?php

namespace App\Services;

use App\Enums\PlaylistVisibility;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Support\Persian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** ساخت، ویرایش و حذف پلی‌لیست و مدیریت آهنگ‌های آن. بدون کش. */
class PlaylistService
{
    public const MAX_PLAYLISTS = 50;

    public const MAX_SONGS = 200;

    public const COVER_DIRECTORY = 'playlists';

    public function __construct(private readonly PublicFileStorage $files)
    {
    }

    /**
     * @param  array{title: string, description?: ?string, visibility?: string, cover_token?: ?string}  $data
     */
    public function create(User $user, array $data): Playlist
    {
        if ($user->playlists()->count() >= self::MAX_PLAYLISTS) {
            throw ValidationException::withMessages([
                'title' => __('site.playlists.limit_playlists', ['max' => Persian::digits(self::MAX_PLAYLISTS)]),
            ]);
        }

        return $user->playlists()->create([
            'title' => $data['title'],
            'description' => $this->clean($data['description'] ?? null),
            'visibility' => PlaylistVisibility::tryFrom((string) ($data['visibility'] ?? '')) ?? PlaylistVisibility::Private,
            'cover_path' => $this->files->replace($data['cover_token'] ?? null, null, self::COVER_DIRECTORY, $user),
        ]);
    }

    /**
     * @param  array{title: string, description?: ?string, visibility?: string, cover_token?: ?string}  $data
     */
    public function update(Playlist $playlist, array $data, bool $removeCover = false): Playlist
    {
        $playlist->fill([
            'title' => $data['title'],
            'description' => $this->clean($data['description'] ?? null),
            'visibility' => PlaylistVisibility::tryFrom((string) ($data['visibility'] ?? '')) ?? $playlist->visibility,
            'cover_path' => $this->files->replace($data['cover_token'] ?? null, $playlist->cover_path, self::COVER_DIRECTORY, $playlist->user, $removeCover),
        ])->save();

        return $playlist;
    }

    public function delete(Playlist $playlist): void
    {
        $this->files->delete($playlist->cover_path);
        $playlist->delete();
    }

    /** @return bool true اگر تازه اضافه شد، false اگر از قبل در پلی‌لیست بود */
    public function addSong(Playlist $playlist, Song $song): bool
    {
        if (! $song->isPublished()) {
            throw ValidationException::withMessages(['song' => __('site.playlists.song_unavailable')]);
        }

        if ($playlist->songs()->whereKey($song->getKey())->exists()) {
            return false;
        }

        if ($playlist->songs()->count() >= self::MAX_SONGS) {
            throw ValidationException::withMessages([
                'song' => __('site.playlists.limit_songs', ['max' => Persian::digits(self::MAX_SONGS)]),
            ]);
        }

        $position = ((int) DB::table('playlist_song')->where('playlist_id', $playlist->getKey())->max('position')) + 1;

        try {
            $playlist->songs()->attach($song->getKey(), ['position' => $position]);
        } catch (UniqueConstraintViolationException) {
            return false; // درخواست هم‌زمان؛ همان آهنگ قبلاً اضافه شده است.
        }

        $playlist->touch();

        return true;
    }

    /** @return bool true اگر واقعاً برداشته شد */
    public function removeSong(Playlist $playlist, Song $song): bool
    {
        $removed = $playlist->songs()->detach($song->getKey()) > 0;

        if ($removed) {
            $playlist->touch();
        }

        return $removed;
    }

    /**
     * پلی‌لیست‌های کاربر برای مودال «افزودن به پلی‌لیست»؛ has_song مشخص می‌کند این آهنگ در آن هست یا نه.
     *
     * @return Collection<int, Playlist>
     */
    public function forPicker(User $user, Song $song): Collection
    {
        return $user->playlists()
            ->withSongsCount()
            ->withExists(['songs as has_song' => fn ($query) => $query->whereKey($song->getKey())])
            ->latest('updated_at')
            ->orderByDesc('id')
            ->get();
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
