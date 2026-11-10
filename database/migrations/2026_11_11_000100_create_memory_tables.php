<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('segment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->unsignedSmallInteger('surah_no');
            $table->string('mode', 10)->default('size');          // size|manual
            $table->unsignedTinyInteger('segment_size')->nullable();
            $table->json('manual_starts')->nullable();
            $table->foreignId('set_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('set_by_role', 10)->nullable();         // teacher|parent|admin
            $table->timestamps();
            $table->unique(['child_id', 'surah_no']);
        });

        Schema::create('ayah_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_no');
            $table->json('split_after_words');
            $table->foreignId('set_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('set_by_role', 10)->nullable();
            $table->timestamps();
            $table->unique(['child_id', 'surah_no', 'ayah_no']);
        });

        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('idx');
            $table->unsignedSmallInteger('ayah_from');
            $table->unsignedSmallInteger('word_from')->default(1);
            $table->unsignedSmallInteger('ayah_to');
            $table->unsignedSmallInteger('word_to');
            $table->string('status', 12)->default('none');         // none|learning|memorised
            $table->timestamp('memorised_at')->nullable();
            $table->float('stability_days')->nullable();
            $table->float('last_quality')->nullable();             // 0..1
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['child_id', 'surah_no', 'deleted_at']);
            $table->index(['child_id', 'status']);
        });

        Schema::create('recitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role_context', 10);                    // teacher|parent|admin
            $table->string('kind', 12);                            // new|near_review|far_review|test
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_from');
            $table->unsignedSmallInteger('word_from')->default(1);
            $table->unsignedSmallInteger('ayah_to');
            $table->unsignedSmallInteger('word_to');
            $table->json('segment_ids')->nullable();
            $table->json('segment_scores')->nullable();            // {segment_id: auto score}
            $table->decimal('auto_score', 4, 2);
            $table->decimal('final_score', 4, 2);
            $table->foreignId('adjusted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('adjusted_role', 12)->nullable();
            $table->string('adjust_reason', 60)->nullable();
            $table->string('adjust_note', 255)->nullable();
            $table->timestamp('adjusted_at')->nullable();
            $table->string('grade', 30)->nullable();
            $table->unsignedInteger('duration_sec')->nullable();
            $table->text('notes')->nullable();
            $table->string('source', 14)->default('halaqa');       // halaqa|home|audio_review
            $table->timestamp('recorded_at');
            $table->uuid('offline_uuid')->nullable()->unique();
            $table->timestamps();
            $table->index(['child_id', 'recorded_at']);
        });

        Schema::create('recitation_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recitation_id')->constrained('recitations')->cascadeOnDelete();
            $table->unsignedSmallInteger('ayah_no');
            $table->unsignedSmallInteger('word_no')->nullable();
            $table->foreignId('error_type_id')->constrained('error_types');
            $table->decimal('cost', 4, 2);                         // copy at time of recording
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['recitation_id']);
        });

        Schema::create('segment_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('segment_id')->constrained('segments')->cascadeOnDelete();
            $table->foreignId('recitation_id')->nullable()->constrained('recitations')->nullOnDelete();
            $table->decimal('score_used', 4, 2);
            $table->float('stability_before')->nullable();
            $table->float('stability_after');
            $table->boolean('first_memorised')->default(false);
            $table->string('status_before', 12)->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();
            $table->index(['segment_id', 'reviewed_at']);
        });

        Schema::create('strength_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('day');
            $table->float('avg_strength')->nullable();
            $table->unsignedInteger('memorised_segments')->default(0);
            $table->json('counts')->nullable();                    // {strong,review,weak,none}
            $table->unsignedInteger('memorised_words')->default(0);
            $table->timestamps();
            $table->unique(['child_id', 'day']);
        });
    }

    public function down(): void
    {
        foreach (['strength_snapshots', 'segment_reviews', 'recitation_errors', 'recitations', 'segments', 'ayah_splits', 'segment_plans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
