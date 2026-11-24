<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-09 W5: exact audio sizes per reciter × quality × scope (quran / juz / surah), measured from the served files. Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('audio_sizes')) {
            return;
        }
        Schema::create('audio_sizes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('reciter_id');
            $t->string('quality', 8);   // low (32 kbps) | std (64 kbps)
            $t->string('scope', 8);     // quran | juz | surah
            $t->unsignedSmallInteger('scope_no')->default(0);
            $t->unsignedInteger('files');
            $t->unsignedBigInteger('bytes');
            $t->timestamp('measured_at')->nullable();
            $t->unique(['reciter_id', 'quality', 'scope', 'scope_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_sizes');
    }
};
