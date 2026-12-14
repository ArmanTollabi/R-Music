<?php

use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\Admin\AlbumController;
use App\Http\Controllers\Admin\ArchiveUploadController;
use App\Http\Controllers\Admin\ArtistController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\AudioUploadController;
use App\Http\Controllers\Admin\ImageUploadController;
use App\Http\Controllers\Admin\SongController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\StatsDataController;
use App\Http\Controllers\Admin\StatsExportController;
use App\Http\Controllers\Admin\StatsLiveController;
use App\Http\Controllers\Admin\UserController;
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

        Route::get('stats/data', StatsDataController::class)
            ->middleware(['can:viewStats,'.User::class, 'throttle:120,1'])
            ->name('stats.data');

        Route::get('stats/live', StatsLiveController::class)
            ->middleware(['can:viewStats,'.User::class, 'throttle:60,1'])
            ->name('stats.live');

        Route::get('stats/export', StatsExportController::class)
            ->middleware(['can:viewStats,'.User::class, 'throttle:30,1'])
            ->name('stats.export');

        // آپلود ایجکسی تصویر برش‌خورده (موقت). مصرف نهایی هنگام ذخیره‌ی فرم‌ها.
        Route::post('uploads/images', [ImageUploadController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('uploads.images');

        Route::post('uploads/audio', [AudioUploadController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('uploads.audio');

        // آپلود تکه‌تکه‌ی zip/rar آلبوم (هر تکه یک درخواست؛ برای فایل‌های تا ۵۰۰ مگابایت).
        Route::post('uploads/archive', [ArchiveUploadController::class, 'store'])
            ->middleware('throttle:900,1,archive')
            ->name('uploads.archive');

        // تنظیمات کلی سایت: فقط سازنده (UserPolicy@manageSettings).
        Route::middleware('can:manageSettings,'.User::class)->group(function () {
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });

        Route::resource('songs', SongController::class)->except('show');
        Route::resource('albums', AlbumController::class)->except('show');
        Route::resource('comments', CommentController::class)->only(['index', 'edit', 'update', 'destroy']);
        Route::patch('comments/{comment}/status', [CommentController::class, 'status'])->name('comments.status');

        // کاربران: نویسنده و سازنده فهرست را می‌بینند؛ ساخت، ویرایش و حذف فقط سازنده (UserPolicy@manage).
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::middleware('can:manage,'.User::class)->group(function () {
            Route::resource('users', UserController::class)->except(['index', 'show']);
        });

        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('artists', ArtistController::class)->except('show');
    });
