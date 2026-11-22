<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('dashboard.profile', ['user' => $request->user()]);
    }

    /** فقط نام قابل تغییر است؛ ایمیل و نقش هرگز از این مسیر عوض نمی‌شوند. */
    public function update(ProfileRequest $request): RedirectResponse
    {
        $request->user()->update(['name' => $request->validated('name')]);

        return redirect()->route('dashboard.profile')->with('success', __('site.account.saved'));
    }
}
