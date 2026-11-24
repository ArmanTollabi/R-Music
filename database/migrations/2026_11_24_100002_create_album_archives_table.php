<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** فایل zip/rar کل آلبوم، یکی برای هر کیفیت (۱۲۸ و ۳۲۰). */
    public function up(): void
    {
        Schema::create('album_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('quality');
            $table->string('path');
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamps();

            $table->unique(['album_id', 'quality']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('album_archives');
    }
};
