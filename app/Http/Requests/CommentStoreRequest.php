<?php

namespace App\Http\Requests;

use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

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
        return [
            'body' => ['required', 'string', 'min:2', 'max:1000'],
            // پاسخ فقط به کامنتی از همین آهنگ.
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')->where('song_id', $this->route('song')->getKey())],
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
