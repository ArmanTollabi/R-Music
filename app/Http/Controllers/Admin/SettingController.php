<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manageSettings', User::class);

        return view('admin.settings', [
            'suggestionsCount' => (int) Setting::get(Setting::DAILY_SUGGESTIONS_COUNT, 6),
        ]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        Setting::set(Setting::DAILY_SUGGESTIONS_COUNT, (string) $request->validated('daily_suggestions_count'));

        return redirect()->route('admin.settings.edit')->with('success', __('admin.settings.updated'));
    }
}
