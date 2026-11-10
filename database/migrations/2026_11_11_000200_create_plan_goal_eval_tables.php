<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('age_bands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('min_age');
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->decimal('expected_pages_month', 5, 2);
            $table->unsignedSmallInteger('expected_new_segments_month')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('eval_components', function (Blueprint $table) {
            $table->id();
            $table->string('key', 20)->unique();         // quality|achievement|retention|commitment
            $table->string('name_ar');
            $table->unsignedSmallInteger('weight');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('eval_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->unsignedTinyInteger('min_score');
            $table->string('color', 7);
            $table->timestamps();
        });
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->string('period', 7);                 // YYYY-MM
            $table->foreignId('age_band_id')->nullable()->constrained('age_bands')->nullOnDelete();
            $table->json('components');                  // {key: score}
            $table->json('weights');                     // copy at calc time
            $table->json('details')->nullable();         // pages, sessions, ... for notes
            $table->unsignedTinyInteger('final_score');
            $table->string('level')->nullable();
            $table->string('level_color', 7)->nullable();
            $table->unsignedTinyInteger('percentile_age')->nullable();
            $table->unsignedTinyInteger('percentile_halaqa')->nullable();
            $table->unsignedTinyInteger('percentile_dar')->nullable();
            $table->json('group_sizes')->nullable();
            $table->text('teacher_comment')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['child_id', 'period']);
        });
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->string('title');
            $table->string('target_type', 20);           // surah_range|juz|segments|whole_quran
            $table->json('target');
            $table->date('start_date');
            $table->date('due_date');
            $table->string('status', 12)->default('active'); // active|done|cancelled
            $table->string('forecast_status', 12)->nullable(); // on_track|at_risk|behind|early
            $table->date('forecast_date')->nullable();
            $table->json('forecast')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('daily_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('day');
            $table->json('plan');
            $table->timestamps();
            $table->unique(['child_id', 'day']);
        });
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('halaqa_id')->constrained('halaqat')->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('date');
            $table->string('status', 10);                // present|late|absent|excused
            $table->string('note')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['halaqa_id', 'child_id', 'date']);
            $table->index(['child_id', 'date']);
        });
        Schema::create('home_recordings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_from');
            $table->unsignedSmallInteger('ayah_to');
            $table->string('file_path');
            $table->string('mime', 60)->nullable();
            $table->unsignedInteger('size_bytes')->default(0);
            $table->unsignedInteger('duration')->nullable();
            $table->string('status', 10)->default('pending'); // pending|reviewed
            $table->foreignId('reviewed_recitation_id')->nullable()->constrained('recitations')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['notifications', 'home_recordings', 'attendance', 'daily_plans', 'goals', 'evaluations', 'eval_levels', 'eval_components', 'age_bands'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
