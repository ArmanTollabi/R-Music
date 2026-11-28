<?php

namespace App\Http\Requests;

use App\Models\Comment;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** ثبت کامنت زیر آهنگ (route: song)، آلبوم (route: album) یا پلی‌لیست (route: playlist). */
class CommentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Comment::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => trim((string) $this->input('body', ''))]);
    }

    public function rules(): array
    {
        $subject = $this->route('song') ?? $this->route('album') ?? $this->route('playlist');
        $column = match (true) {
            $subject instanceof Song => 'song_id',
            $subject instanceof Playlist => 'playlist_id',
            default => 'album_id',
        };

        return [
            'body' => ['required', 'string', 'min:2', 'max:1000'],
            // پاسخ فقط به کامنتی از همین آهنگ/آلبوم.
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')->where($column, $subject->getKey())],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => __('site.comments.validation.required'),
            'body.min' => __('site.comments.validation.min'),
            'body.max' => __('site.comments.validation.max'),
            'parent_id.exists' => __('site.comments.validation.parent'),
        ];
    }
}
