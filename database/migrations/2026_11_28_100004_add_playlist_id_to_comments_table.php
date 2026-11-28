<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** کامنت می‌تواند زیر پلی‌لیست هم باشد (دقیقاً یکی از song_id / album_id / playlist_id پر است). */
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('playlist_id')->nullable()->after('album_id')->constrained()->cascadeOnDelete();

            $table->index(['playlist_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        DB::table('comments')->whereNotNull('playlist_id')->delete();

        Schema::table('comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('playlist_id');
        });
    }
};
