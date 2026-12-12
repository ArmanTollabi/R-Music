<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * شمارنده‌ی تجمعی ترافیک آهنگ‌ها. برای هر آهنگ در هر روز فقط یک ردیف، و برای هر ساعت هر روز فقط یک ردیف.
 * هیچ کاربر، IP یا رویداد جداگانه‌ای ذخیره نمی‌شود.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('song_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('plays')->default(0);
            $table->unsignedInteger('radio_plays')->default(0);
            $table->unsignedInteger('downloads')->default(0);
            $table->timestamps();

            $table->unique(['song_id', 'day']);
            $table->index('day');
        });

        Schema::create('listen_hour_stats', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->unsignedTinyInteger('hour');
            $table->unsignedInteger('plays')->default(0);
            $table->unsignedInteger('radio_plays')->default(0);
            $table->timestamps();

            $table->unique(['day', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listen_hour_stats');
        Schema::dropIfExists('song_daily_stats');
    }
};
