<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UPDATE-08 W7 «علّم ولوّن»: a user's own colour marks (+ optional short note of HIS OWN) on a word range of our Tanzil text.
 * Range = (surah, ayah_from, char start inside that ayah's displayed text) → (ayah_to, char end). Layer: personal or a group.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('highlights')) {
            return;
        }
        Schema::create('highlights', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('user_id')->index();
            $t->unsignedBigInteger('group_id')->nullable()->index(); // null = personal layer
            $t->unsignedSmallInteger('surah_no');
            $t->unsignedSmallInteger('ayah_from');
            $t->unsignedSmallInteger('cs');
            $t->unsignedSmallInteger('ayah_to');
            $t->unsignedSmallInteger('ce');
            $t->unsignedTinyInteger('color');
            $t->string('note', 200)->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['surah_no', 'ayah_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('highlights');
    }
};
