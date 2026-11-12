<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-04 W7 «التسميع الآلي»: one recorded session → ASR → alignment → provisional recitation(s) → human review. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('voice_tasmees')) {
            return;
        }
        Schema::create('voice_tasmees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $t->unsignedBigInteger('group_id')->nullable()->index();
            $t->foreignId('user_id')->constrained('users');               // who recorded (learner / guardian / teacher)
            $t->json('items');                                            // parts [{s, from, to, kind}]
            $t->string('status', 16)->default('uploading');               // uploading|queued|processing|done|needs_review|reviewed|failed
            $t->string('audio_path')->nullable();                         // private disk; deleted after retention
            $t->string('mime', 40)->nullable();
            $t->unsignedInteger('bytes')->default(0);
            $t->unsignedInteger('duration_ms')->nullable();
            $t->json('transcript')->nullable();                           // heard words with timestamps
            $t->json('alignment')->nullable();                            // per expected word verdict (+ reviewer overrides)
            $t->decimal('proposed_score', 4, 2)->nullable();
            $t->decimal('confidence', 4, 3)->nullable();
            $t->json('recitation_ids')->nullable();                       // provisional recitations created from it
            $t->decimal('rtf', 5, 2)->nullable();                         // processing time / audio time
            $t->string('error', 255)->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamp('audio_deleted_at')->nullable();
            $t->timestamps();
            $t->index(['child_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_tasmees');
    }
};
