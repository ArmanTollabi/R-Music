<?php

use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\Admin\ArtistController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\AudioUploadController;
use App\Http\Controllers\Admin\ImageUploadController;
use App\Http\Controllers\Admin\SongController;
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

        // آپلود ایجکسی تصویر برش‌خورده (موقت). مصرف نهایی هنگام ذخیره‌ی فرم‌ها.
        Route::post('uploads/images', [ImageUploadController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('uploads.images');

        Route::post('uploads/audio', [AudioUploadController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('uploads.audio');

        Route::resource('songs', SongController::class)->except('show');
        Route::resource('comments', CommentController::class)->only(['index', 'edit', 'update', 'destroy']);
        Route::patch('comments/{comment}/status', [CommentController::class, 'status'])->name('comments.status');

        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('artists', ArtistController::class)->except('show');
    });
