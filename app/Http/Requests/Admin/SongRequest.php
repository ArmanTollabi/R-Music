<?php

namespace App\Http\Requests\Admin;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Http\Requests\Concerns\ReadsJalaliInput;
use App\Models\Song;
use App\Rules\TemporaryUpload;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SongRequest extends FormRequest
{
    use ReadsJalaliInput;

    public function authorize(): bool
    {
        $song = $this->song();

        return $song !== null
            ? $this->user()->can('update', $song)
            : $this->user()->can('create', Song::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = $this->input('slug');

        $this->merge([
            'slug' => filled($slug) ? (Song::normalizeSlug((string) $slug) ?: null) : null,
            // تاریخ فقط برای وضعیت «زمان‌بندی‌شده» خوانده می‌شود.
            'published_at' => $this->input('status') === PublicationState::Scheduled->value
                ? $this->utcFromJalaliInput('published_at', requireTime: true)
                : null,
            'artists' => $this->cleanIds('artists'),
            'categories' => $this->cleanIds('categories'),
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('songs', 'slug')->ignore($this->song()?->getKey())],
            'lyrics' => ['nullable', 'string', 'max:50000'],
            'artists' => ['nullable', 'array', 'max:10'],
            'artists.*' => ['integer', 'distinct', 'exists:artists,id'],
            'categories' => ['required', 'array', 'min:1', 'max:20'],
            'categories.*' => ['integer', 'distinct', 'exists:categories,id'],
            'cover_token' => ['nullable', 'string', new TemporaryUpload($this->user())],
            'remove_cover' => ['nullable', 'boolean'],
            'status' => ['required', Rule::enum(PublicationState::class)],
            // زمان‌بندی فقط برای آینده؛ زمان گذشته (یا همین لحظه) خطا می‌دهد.
            'published_at' => [
                'bail',
                'required_if:status,'.PublicationState::Scheduled->value,
                'nullable',
                'date',
                function (string $attribute, mixed $value, Closure $fail) {
                    // مقدار به‌صورت UTC ساخته شده؛ مقایسه هم صریحاً با UTC انجام می‌شود تا به timezone برنامه وابسته نباشد.
                    if (Carbon::parse($value, 'UTC')->lte(now())) {
                        $fail(__('admin.errors.schedule_past'));
                    }
                },
            ],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ];

        foreach (AudioQuality::cases() as $quality) {
            $rules['file_'.$quality->value.'_token'] = ['nullable', 'string', new TemporaryUpload($this->user())];
            $rules['remove_file_'.$quality->value] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    /**
     * برای وضعیت «منتشرشده» و «زمان‌بندی‌شده»، حداقل یک فایل صوتی (جدید یا موجودِ حذف‌نشده) لازم است.
     * پیش‌نویس می‌تواند بدون فایل ذخیره شود.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('status') === PublicationState::Draft->value) {
                    return;
                }

                $song = $this->song();
                $available = 0;

                foreach (AudioQuality::cases() as $quality) {
                    $uploaded = filled($this->input('file_'.$quality->value.'_token'));
                    $kept = $song?->fileFor($quality) !== null && ! $this->boolean('remove_file_'.$quality->value);

                    if ($uploaded || $kept) {
                        $available++;
                    }
                }

                if ($available === 0) {
                    $validator->errors()->add('audio', __('admin.errors.song_needs_file'));
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'published_at.required_if' => __('admin.errors.schedule_required'),
            'published_at.date' => __('admin.errors.schedule_invalid'),
        ];
    }

    public function attributes(): array
    {
        return __('admin.fields');
    }

    private function song(): ?Song
    {
        $song = $this->route('song');

        return $song instanceof Song ? $song : null;
    }

    /** @return list<mixed> */
    private function cleanIds(string $key): array
    {
        return array_values(array_filter((array) $this->input($key), fn ($id) => $id !== null && $id !== ''));
    }
}
