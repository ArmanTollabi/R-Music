<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * کامنت حالا می‌تواند زیر آهنگ یا زیر آلبوم باشد (دقیقاً یکی از song_id / album_id پر است).
     * edited_at زمان آخرین ویرایش متن توسط صاحب کامنت است.
     */
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('song_id')->nullable()->change();
            $table->foreignId('album_id')->nullable()->after('song_id')->constrained()->cascadeOnDelete();
            $table->timestamp('edited_at')->nullable()->after('approved_at');

            $table->index(['album_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        // کامنت‌های آلبوم بدون song_id نمی‌توانند به ستون اجباری برگردند.
        \Illuminate\Support\Facades\DB::table('comments')->whereNotNull('album_id')->delete();

        Schema::table('comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('album_id');
            $table->dropColumn('edited_at');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('song_id')->nullable(false)->change();
        });
    }
};
