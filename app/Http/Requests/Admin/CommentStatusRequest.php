<?php

namespace App\Http\Requests\Admin;

use App\Enums\CommentStatus;
use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** تأیید یا بازگرداندن کامنت به انتظار (Policy: CommentPolicy@moderate). */
class CommentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $comment = $this->route('comment');

        return $comment instanceof Comment && $this->user()->can('moderate', $comment);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(CommentStatus::class)],
        ];
    }
}
