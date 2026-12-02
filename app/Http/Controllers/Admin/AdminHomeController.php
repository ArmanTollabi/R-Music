<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminHomeController extends Controller
{
    /** سازنده به آمار می‌رود و نویسنده به اولین بخش قابل‌دسترس. */
    public function __invoke(Request $request): RedirectResponse
    {
        return $request->user()->isCreator()
            ? redirect()->route('admin.stats')
            : redirect()->route('admin.categories.index');
    }
}
