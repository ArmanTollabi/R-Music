<?php

namespace App\Http\Requests\Dashboard;

use App\Enums\PlaylistVisibility;
use App\Models\Playlist;
use App\Rules\TemporaryUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ساخت و ویرایش پلی‌لیست (مودال داشبورد و مودال صفحه‌ی آهنگ). دسترسی واقعی در Controller با Policy. */
class PlaylistRequest extends FormRequest
{
    public const TITLE_MIN = 2;

    public const TITLE_MAX = 60;

    public const DESCRIPTION_MAX = 300;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title', '')),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:'.self::TITLE_MIN, 'max:'.self::TITLE_MAX],
            'description' => ['nullable', 'string', 'max:'.self::DESCRIPTION_MAX],
            'visibility' => ['required', Rule::enum(PlaylistVisibility::class)],
            'cover_token' => ['nullable', 'string', new TemporaryUpload($this->user())],
            'remove_cover' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => __('site.playlists.fields.title'),
            'description' => __('site.playlists.fields.description'),
            'visibility' => __('site.playlists.fields.visibility'),
            'cover_token' => __('site.playlists.fields.cover'),
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => __('site.playlists.validation.title_required'),
            'title.min' => __('site.playlists.validation.title_min', ['min' => \App\Support\Persian::digits(self::TITLE_MIN)]),
            'title.max' => __('site.playlists.validation.title_max', ['max' => \App\Support\Persian::digits(self::TITLE_MAX)]),
            'description.max' => __('site.playlists.validation.description_max', ['max' => \App\Support\Persian::digits(self::DESCRIPTION_MAX)]),
            'visibility.required' => __('site.playlists.validation.visibility'),
            'visibility.enum' => __('site.playlists.validation.visibility'),
        ];
    }

    /** برای service: داده‌های تمیز + نشانه‌ی حذف کاور. */
    public function playlistData(): array
    {
        return [
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'visibility' => $this->validated('visibility'),
            'cover_token' => $this->validated('cover_token'),
        ];
    }
}
