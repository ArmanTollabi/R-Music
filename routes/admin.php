<?php

use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\Admin\ArtistController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\StatsController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// پنل مدیریت: فقط نویسنده و سازنده (Policy: UserPolicy@accessAdmin).
Route::middleware(['auth', 'can:accessAdmin,'.User::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminHomeController::class)->name('home');

        Route::get('stats', StatsController::class)
            ->middleware('can:viewStats,'.User::class)
            ->name('stats');

        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('artists', ArtistController::class)->except('show');
    });
