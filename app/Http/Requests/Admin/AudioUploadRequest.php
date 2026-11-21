<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class AudioUploadRequest extends FormRequest
{
    /** سقف حجم هر فایل صوتی (کیلوبایت). php.ini هم باید بیشتر از این اجازه بدهد. */
    public const MAX_KB = 65536;

    public function authorize(): bool
    {
        return $this->user()?->can('accessAdmin', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'audio' => ['required', 'file', 'mimes:mp3,mpga', 'max:'.self::MAX_KB],
        ];
    }

    public function attributes(): array
    {
        return ['audio' => __('admin.audio.attribute')];
    }
}
