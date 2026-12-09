<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse|JsonResponse
    {
        // نقش در fillable نیست؛ هر کاربر جدید همیشه «کاربر معمولی» است.
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        // ثبت‌نام پاپ‌آپ (ایجکسی): بدون ریدایرکت؛ توکن CSRF تازه برای ادامه‌ی کار در همان صفحه.
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'csrf' => csrf_token()]);
        }

        return redirect()->intended(route('home'));
    }
}
