<?php

namespace App\Http\Requests\Admin;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Http\Requests\Concerns\ReadsJalaliInput;
use App\Models\Album;
use App\Rules\TemporaryUpload;
use App\Services\ChunkedUpload;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AlbumRequest extends FormRequest
{
    use ReadsJalaliInput;

    public const MAX_TRACKS = 100;

    public function authorize(): bool
    {
        $album = $this->album();

        return $album !== null
            ? $this->user()->can('update', $album)
            : $this->user()->can('create', Album::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = $this->input('slug');

        $this->merge([
            'slug' => filled($slug) ? (Album::normalizeSlug((string) $slug) ?: null) : null,
            'published_at' => $this->input('status') === PublicationState::Scheduled->value
                ? $this->utcFromJalaliInput('published_at', requireTime: true)
                : null,
            'artists' => $this->cleanIds('artists'),
            'categories' => $this->cleanIds('categories'),
            // فقط ردیف‌های آرایه‌ای؛ مقدارهای عجیب (رشته و ...) نادیده گرفته می‌شوند.
            'tracks' => array_filter((array) $this->input('tracks', []), 'is_array'),
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('albums', 'slug')->ignore($this->album()?->getKey())],
            'artists' => ['nullable', 'array', 'max:10'],
            'artists.*' => ['integer', 'distinct', 'exists:artists,id'],
            'categories' => ['nullable', 'array', 'max:20'],
            'categories.*' => ['integer', 'distinct', 'exists:categories,id'],
            'cover_token' => ['nullable', 'string', new TemporaryUpload($this->user())],
            'remove_cover' => ['nullable', 'boolean'],
            'status' => ['required', Rule::enum(PublicationState::class)],
            'published_at' => [
                'bail',
                'required_if:status,'.PublicationState::Scheduled->value,
                'nullable',
                'date',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (Carbon::parse($value, 'UTC')->lte(now())) {
                        $fail(__('admin.errors.schedule_past'));
                    }
                },
            ],
            'tracks' => ['nullable', 'array', 'max:'.self::MAX_TRACKS],
            'tracks.*.id' => ['nullable', 'integer', Rule::exists('album_tracks', 'id')->where('album_id', $this->album()?->getKey() ?? 0)],
            'tracks.*.title' => ['required', 'string', 'max:150'],
        ];

        foreach (AudioQuality::cases() as $quality) {
            $q = $quality->value;
            $rules['archive_'.$q.'_token'] = ['nullable', 'string', new TemporaryUpload($this->user(), ChunkedUpload::EXTENSIONS)];
            $rules['remove_archive_'.$q] = ['nullable', 'boolean'];
            $rules['tracks.*.file_'.$q.'_token'] = ['nullable', 'string', new TemporaryUpload($this->user(), ['mp3', 'mpga'])];
            $rules['tracks.*.remove_file_'.$q] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    /**
     * - هر آهنگ تکی باید حداقل یک فایل (۱۲۸ یا ۳۲۰) داشته باشد.
     * - آلبوم «منتشرشده» یا «زمان‌بندی‌شده» حداقل یک آرشیو یا یک آهنگ تکی لازم دارد؛ پیش‌نویس می‌تواند خالی باشد.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $album = $this->album();
                $existingTracks = $album?->tracks()->with('files')->get()->keyBy('id') ?? collect();

                $trackCount = 0;

                foreach ((array) $this->input('tracks', []) as $key => $row) {
                    $trackCount++;
                    $existing = isset($row['id']) ? $existingTracks->get((int) $row['id']) : null;
                    $has = false;

                    foreach (AudioQuality::cases() as $quality) {
                        $uploaded = filled($row['file_'.$quality->value.'_token'] ?? null);
                        $kept = $existing?->fileFor($quality) !== null && empty($row['remove_file_'.$quality->value]);
                        $has = $has || $uploaded || $kept;
                    }

                    if (! $has) {
                        $validator->errors()->add('tracks.'.$key.'.files', __('admin.errors.track_needs_file'));
                    }
                }

                if ($this->input('status') === PublicationState::Draft->value) {
                    return;
                }

                $archives = 0;

                foreach (AudioQuality::cases() as $quality) {
                    $uploaded = filled($this->input('archive_'.$quality->value.'_token'));
                    $kept = $album?->archiveFor($quality) !== null && ! $this->boolean('remove_archive_'.$quality->value);
                    $archives += ($uploaded || $kept) ? 1 : 0;
                }

                if ($archives === 0 && $trackCount === 0) {
                    $validator->errors()->add('archive', __('admin.errors.album_needs_file'));
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'published_at.required_if' => __('admin.errors.schedule_required'),
            'published_at.date' => __('admin.errors.schedule_invalid'),
            'tracks.*.title.required' => __('admin.errors.track_needs_title'),
        ];
    }

    public function attributes(): array
    {
        return __('admin.fields') + [
            'tracks.*.title' => __('admin.fields.track_title'),
            'tracks.*.file_128_token' => __('admin.fields.track_file_128'),
            'tracks.*.file_320_token' => __('admin.fields.track_file_320'),
            'archive_128_token' => __('admin.fields.archive_128'),
            'archive_320_token' => __('admin.fields.archive_320'),
        ];
    }

    private function album(): ?Album
    {
        $album = $this->route('album');

        return $album instanceof Album ? $album : null;
    }

    /** @return list<mixed> */
    private function cleanIds(string $key): array
    {
        return array_values(array_filter((array) $this->input($key), fn ($id) => $id !== null && $id !== ''));
    }
}
