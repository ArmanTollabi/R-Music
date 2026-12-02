<?php

namespace App\Http\Requests\Admin;

use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;

/** ویرایش متن کامنت توسط نویسنده/سازنده (فقط کامنت تأییدشده؛ Policy: CommentPolicy@update). */
class CommentRequest extends FormRequest
{
    public const MAX_LENGTH = 2000;

    public function authorize(): bool
    {
        $comment = $this->route('comment');

        return $comment instanceof Comment && $this->user()->can('update', $comment);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => is_string($this->input('body')) ? trim($this->input('body')) : $this->input('body')]);
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:'.self::MAX_LENGTH],
        ];
    }

    public function attributes(): array
    {
        return __('admin.fields');
    }
}
