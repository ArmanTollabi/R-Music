<?php

namespace App\Http\Requests\Dashboard;

use App\Rules\TemporaryUpload;
use Illuminate\Foundation\Http\FormRequest;

class AvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'avatar_token' => ['nullable', 'string', new TemporaryUpload($this->user())],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }
}
