<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use App\Rules\TemporaryUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/** ساخت و ویرایش کاربر توسط سازنده (UserPolicy@manage). نقش و ایمیل فقط از این مسیر عوض می‌شوند. */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', User::class);
    }

    protected function prepareForValidation(): void
    {
        $target = $this->target();

        $this->merge([
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
            // نقش خود سازنده قابل تغییر نیست و فیلدش در فرم غیرفعال است؛ پس اگر نیامد، همان نقش فعلی حساب می‌شود.
            'role' => $this->has('role') || $target === null ? $this->input('role') : $target->role->value,
        ]);
    }

    public function rules(): array
    {
        $target = $this->target();

        return [
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target?->getKey())],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => [
                $target === null ? 'required' : 'nullable',
                'string',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
            'avatar_token' => ['nullable', 'string', new TemporaryUpload($this->user())],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /** تغییر نقش فقط وقتی مجاز است که Policy اجازه بدهد (نه برای خود سازنده). */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $target = $this->target();

                if ($target === null || $validator->errors()->has('role')) {
                    return;
                }

                if ($this->input('role') !== $target->role->value && ! $this->user()->can('updateRole', $target)) {
                    $validator->errors()->add('role', __('admin.errors.role_self'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return __('admin.fields');
    }

    private function target(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
