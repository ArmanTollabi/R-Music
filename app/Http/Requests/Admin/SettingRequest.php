<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public const MIN_SUGGESTIONS = 1;

    public const MAX_SUGGESTIONS = 30;

    public function authorize(): bool
    {
        return $this->user()->can('manageSettings', User::class);
    }

    public function rules(): array
    {
        return [
            'daily_suggestions_count' => ['required', 'integer', 'min:'.self::MIN_SUGGESTIONS, 'max:'.self::MAX_SUGGESTIONS],
        ];
    }

    public function attributes(): array
    {
        return __('admin.fields');
    }
}
