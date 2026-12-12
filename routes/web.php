<?php

use App\Http\Controllers\Dashboard\AvatarController;
use App\Http\Controllers\Dashboard\LikeController;
use App\Http\Controllers\Dashboard\PlaylistController as DashboardPlaylistController;
use App\Http\Controllers\Dashboard\PlaylistSongController;
use App\Http\Controllers\Dashboard\ProfileController;
use App\Http\Controllers\SongLikeController;
use App\Http\Controllers\AlbumCommentController;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\ArtistController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentManageController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlaylistCommentController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\PlaylistLikeController;
use App\Http\Controllers\RadioController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SearchResultsController;
use App\Http\Controllers\SongCommentController;
use App\Http\Controllers\SongController;
use App\Http\Controllers\SongListenController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// آهنگ‌ها: دانلود برای مهمان هم آزاد است، با محدودیت تعداد.
Route::get('/songs', [SongController::class, 'index'])->name('songs.index');
Route::get('/songs/{song}', [SongController::class, 'show'])->name('songs.show');
Route::get('/songs/{song}/download/{quality}', [SongController::class, 'download'])
    ->whereIn('quality', ['128', '320'])
    ->middleware('throttle:30,1')
    ->name('songs.download');

// پخش با پشتیبانی از Range (جلو/عقب کردن آهنگ). سرور داخلی PHP برای فایل‌های ثابت Range ندارد، پس پخش از اینجا می‌گذرد.
Route::get('/songs/{song}/stream/{quality}', [SongController::class, 'stream'])
    ->whereIn('quality', ['128', '320'])
    ->middleware('throttle:240,1')
    ->name('songs.stream');

// پخش معتبر: پلیر بعد از چند ثانیه شنیدن واقعی این را می‌زند. مهمان هم مجاز است. هویت کسی ذخیره نمی‌شود.
Route::post('/songs/{song}/listens', [SongListenController::class, 'store'])
    ->middleware('throttle:60,1,listens')
    ->name('songs.listens');

Route::get('/albums', [AlbumController::class, 'index'])->name('albums.index');
Route::get('/albums/{album}', [AlbumController::class, 'show'])->name('albums.show');
Route::get('/albums/{album}/download/{quality}', [AlbumController::class, 'download'])
    ->whereIn('quality', ['128', '320'])
    ->middleware('throttle:30,1,album-download')
    ->name('albums.download');
Route::get('/albums/{album}/tracks/{track}/download/{quality}', [AlbumController::class, 'downloadTrack'])
    ->whereNumber('track')
    ->whereIn('quality', ['128', '320'])
    ->middleware('throttle:30,1,album-download')
    ->name('albums.tracks.download');

Route::get('/artists', [ArtistController::class, 'index'])->name('artists.index');
Route::get('/artists/{artist}', [ArtistController::class, 'show'])->name('artists.show');
Route::get('/artists/{artist}/songs', [ArtistController::class, 'songs'])->name('artists.songs');

Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');

// پلی‌لیست‌های عمومی.
Route::get('/playlists', [PlaylistController::class, 'index'])->name('playlists.index');
Route::get('/playlists/{playlist}', [PlaylistController::class, 'show'])->name('playlists.show');

Route::get('/radio', [RadioController::class, 'show'])->name('radio');
Route::get('/radio/next', [RadioController::class, 'next'])->middleware('throttle:60,1')->name('radio.next');

// سئو: robots.txt و نقشه‌ی سایت. فایل ثابت public/robots.txt نباید وجود داشته باشد، وگرنه جلوی این مسیر را می‌گیرد.
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->middleware('throttle:60,1')->name('sitemap.index');
Route::get('/sitemap-{section}-{page}.xml', [SitemapController::class, 'section'])
    ->where(['section' => '[a-z]+', 'page' => '[0-9]+'])
    ->middleware('throttle:60,1')
    ->name('sitemap.section');

Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');
Route::get('/search/results', SearchResultsController::class)->name('search.results');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

// پسند کردن آهنگ (فقط کاربر واردشده).
Route::middleware(['auth', 'throttle:60,1'])->group(function () {
    Route::post('/songs/{song}/like', [SongLikeController::class, 'store'])->name('songs.like');
    Route::delete('/songs/{song}/like', [SongLikeController::class, 'destroy'])->name('songs.unlike');
    Route::post('/playlists/{playlist}/like', [PlaylistLikeController::class, 'store'])->name('playlists.like');
    Route::delete('/playlists/{playlist}/like', [PlaylistLikeController::class, 'destroy'])->name('playlists.unlike');
});

// داشبورد کاربر (هر سه نقش): اطلاعات کاربری و پسندها.
// پیشوند «comments» شمارنده‌ی محدودیت را از پسند و بقیه‌ی مسیرها جدا می‌کند.
Route::post('/songs/{song}/comments', [SongCommentController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1,comments'])
    ->name('songs.comments.store');
Route::post('/playlists/{playlist}/comments', [PlaylistCommentController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1,comments'])
    ->name('playlists.comments.store');
Route::post('/albums/{album}/comments', [AlbumCommentController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1,comments'])
    ->name('albums.comments.store');

// ویرایش و حذف کامنت (صاحب کامنت و سازنده؛ دسترسی در CommentPolicy بررسی می‌شود).
Route::middleware(['auth', 'throttle:30,1,comment-manage'])->group(function () {
    Route::put('/comments/{comment}', [CommentManageController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{comment}', [CommentManageController::class, 'destroy'])->name('comments.destroy');
});

Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', [ProfileController::class, 'show'])->name('profile');
    Route::put('/', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('likes', [LikeController::class, 'index'])->name('likes');

    // پلی‌لیست‌های من. پیشوند «playlists» شمارنده‌ی محدودیت را از بقیه‌ی مسیرها جدا می‌کند.
    Route::get('playlists', [DashboardPlaylistController::class, 'index'])->name('playlists.index');
    Route::middleware('throttle:60,1,playlists')->group(function () {
        Route::post('playlists', [DashboardPlaylistController::class, 'store'])->name('playlists.store');
        Route::get('playlists/{playlist}', [DashboardPlaylistController::class, 'show'])->name('playlists.show');
        Route::put('playlists/{playlist}', [DashboardPlaylistController::class, 'update'])->name('playlists.update');
        Route::delete('playlists/{playlist}', [DashboardPlaylistController::class, 'destroy'])->name('playlists.destroy');
        Route::get('playlists/picker/{song}', [PlaylistSongController::class, 'picker'])->name('playlists.picker');
        Route::post('playlists/{playlist}/songs/{song}', [PlaylistSongController::class, 'store'])->name('playlists.songs.store');
        Route::delete('playlists/{playlist}/songs/{song}', [DashboardPlaylistController::class, 'removeSong'])->name('playlists.songs.destroy');
    });

    Route::post('avatar/upload', [AvatarController::class, 'store'])->middleware('throttle:20,1')->name('avatar.upload');
    Route::put('avatar', [AvatarController::class, 'update'])->middleware('throttle:20,1')->name('avatar.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// مسیرهای پنل مدیریت
require __DIR__.'/admin.php';
