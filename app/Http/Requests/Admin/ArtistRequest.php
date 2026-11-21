<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ReadsJalaliInput;
use App\Models\Artist;
use App\Rules\TemporaryUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArtistRequest extends FormRequest
{
    use ReadsJalaliInput;

    public function authorize(): bool
    {
        $artist = $this->route('artist');

        return $artist instanceof Artist
            ? $this->user()->can('update', $artist)
            : $this->user()->can('create', Artist::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = $this->input('slug');

        $this->merge([
            'slug' => filled($slug) ? (Artist::normalizeSlug((string) $slug) ?: null) : null,
            'birth_date' => $this->gregorianFromJalaliInput('birth_date'),
            'death_date' => $this->gregorianFromJalaliInput('death_date'),
        ]);
    }

    public function rules(): array
    {
        $artist = $this->route('artist');
        $artist = $artist instanceof Artist ? $artist : null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('artists', 'slug')->ignore($artist?->getKey())],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'death_date' => [
                'nullable',
                'date',
                'before_or_equal:today',
                Rule::when($this->filled('birth_date'), ['after_or_equal:birth_date']),
            ],
            'bio' => ['nullable', 'string', 'max:20000'],
            'photo_token' => ['nullable', 'string', new TemporaryUpload($this->user())],
            'remove_photo' => ['nullable', 'boolean'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return __('admin.fields');
    }
}
