<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name_ar');
            $table->string('rule', 20);          // first_surah|surah|juz|streak|recitations
            $table->unsignedInteger('value')->nullable();
            $table->string('icon', 20)->default('medal'); // medal|flame|star|book
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('child_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
            $table->timestamp('awarded_at');
            $table->timestamps();
            $table->unique(['child_id', 'badge_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_badges');
        Schema::dropIfExists('badges');
    }
};
