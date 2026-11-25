<?php

namespace App\Http\Requests;

use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;

/** ویرایش کامنت در صفحه‌های عمومی؛ دسترسی با CommentPolicy@edit. */
class CommentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $comment = $this->route('comment');

        return $comment instanceof Comment && $this->user()->can('edit', $comment);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => trim((string) $this->input('body', ''))]);
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => __('site.comments.validation.required'),
            'body.min' => __('site.comments.validation.min'),
            'body.max' => __('site.comments.validation.max'),
        ];
    }
}
