<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;

/** ساخت و ویرایش کاربر از پنل مدیریت (نقش و ایمیل فقط اینجا و با اجازه‌ی Policy عوض می‌شوند). */
class UserService
{
    private const AVATAR_DIRECTORY = 'avatars';

    public function __construct(private readonly PublicFileStorage $files)
    {
    }

    /** @param array<string, mixed> $data خروجی UserRequest::validated() */
    public function save(User $user, array $data, User $actor): User
    {
        $creating = ! $user->exists;

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        // role عمداً fillable نیست؛ مستقیم و فقط اینجا (بعد از بررسی Policy در UserRequest) گذاشته می‌شود.
        $user->role = Role::from($data['role']);

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }

        if ($creating) {
            // حسابی که سازنده می‌سازد نیاز به تأیید ایمیل ندارد.
            $user->email_verified_at = now();
        }

        $user->avatar_path = $this->files->replace(
            $data['avatar_token'] ?? null,
            $user->avatar_path,
            self::AVATAR_DIRECTORY,
            $actor,
            ! empty($data['remove_avatar']),
        );

        $user->save();

        return $user;
    }

    public function delete(User $user): void
    {
        $this->files->delete($user->avatar_path);
        $user->delete();
    }
}
