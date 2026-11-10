<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reciters', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name_ar');
            $table->string('style', 12)->default('murattal');   // murattal|muallim|mujawwad
            $table->boolean('has_word_timings')->default(false);
            $table->boolean('includes_basmala')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('active')->default(false);
            $table->string('source_name')->nullable();
            $table->string('source_url')->nullable();
            $table->string('license_note')->nullable();
            $table->unsignedInteger('ayat_available')->default(0);
            $table->unsignedBigInteger('bytes')->default(0);
            $table->json('import_report')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('ayah_audio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reciter_id')->constrained('reciters')->cascadeOnDelete();
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_no');
            $table->string('path_low');
            $table->string('path_std');
            $table->unsignedInteger('duration_ms');
            $table->unsignedInteger('bytes_low')->default(0);
            $table->unsignedInteger('bytes_std')->default(0);
            $table->string('sha256', 64);
            $table->timestamps();
            $table->unique(['reciter_id', 'surah_no', 'ayah_no']);
        });
        Schema::create('ayah_audio_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reciter_id')->constrained('reciters')->cascadeOnDelete();
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_no');
            $table->json('timings');                               // [[word_no, start_ms, end_ms], ...]
            $table->unique(['reciter_id', 'surah_no', 'ayah_no']);
        });
        Schema::create('listening_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reciter_id')->nullable()->constrained('reciters')->nullOnDelete(); // null = اختيار الطفل
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_from');
            $table->unsignedSmallInteger('word_from')->default(1);
            $table->unsignedSmallInteger('ayah_to');
            $table->unsignedSmallInteger('word_to')->nullable();
            $table->unsignedTinyInteger('repeat_each')->default(3);
            $table->unsignedTinyInteger('repeat_range')->default(1);
            $table->date('due_date')->nullable();
            $table->unsignedInteger('done_repeats')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('listening_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('listening_tasks')->nullOnDelete();
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_from');
            $table->unsignedSmallInteger('ayah_to');
            $table->unsignedInteger('repeats_completed')->default(0);
            $table->unsignedInteger('seconds_listened')->default(0);
            $table->date('day');
            $table->timestamps();
            $table->unique(['child_id', 'surah_no', 'ayah_from', 'ayah_to', 'day']);
        });
    }

    public function down(): void
    {
        foreach (['listening_log', 'listening_tasks', 'ayah_audio_words', 'ayah_audio', 'reciters'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
