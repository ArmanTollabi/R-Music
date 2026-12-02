<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('dashboard.profile', ['user' => $request->user()]);
    }

    /** فقط نام قابل تغییر است؛ ایمیل و نقش هرگز از این مسیر عوض نمی‌شوند. */
    public function update(ProfileRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $user->update(['name' => $request->validated('name')]);

        // ذخیره‌ی ایجکسی: صفحه نام تازه را همین‌جا در منو و آواتار عوض می‌کند. بدون JS همان ریدایرکت قبلی.
        if ($request->expectsJson()) {
            return response()->json(['message' => __('site.account.saved'), 'name' => $user->name, 'initial' => mb_substr($user->name, 0, 1)]);
        }

        return redirect()->route('dashboard.profile')->with('success', __('site.account.saved'));
    }
}
