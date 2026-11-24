<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** آهنگ‌های تکی هر آلبوم (برای دانلود جداگانه) با فایل mp3 در یک یا دو کیفیت. */
    public function up(): void
    {
        Schema::create('album_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['album_id', 'position']);
        });

        Schema::create('album_track_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_track_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('quality');
            $table->string('path');
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamps();

            $table->unique(['album_track_id', 'quality']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('album_track_files');
        Schema::dropIfExists('album_tracks');
    }
};
