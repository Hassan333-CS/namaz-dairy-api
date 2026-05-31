<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('namaz_diaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->date('diary_date')->index();
            $table->boolean('fajr')->default(false);
            $table->boolean('dhuhr')->default(false);
            $table->boolean('asr')->default(false);
            $table->boolean('maghrib')->default(false);
            $table->boolean('isha')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            // One diary entry per date per user
            $table->unique(['user_id', 'diary_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('namaz_diaries');
    }
};
