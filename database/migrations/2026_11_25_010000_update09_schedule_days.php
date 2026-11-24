<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-09 W3 «الجدول»: one override per learner per day (amount / off / review only / postponed / other surah). Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schedule_days')) {
            return;
        }
        Schema::create('schedule_days', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $t->date('day');
            $t->string('kind', 12); // custom | off | review | postpone | surah
            $t->unsignedSmallInteger('to_ayah')->nullable(); // custom: «لحد آية …»
            $t->unsignedTinyInteger('surah')->nullable();    // surah: «بدّل السورة»
            $t->unsignedBigInteger('set_by')->nullable();
            $t->string('set_role', 12)->nullable();
            $t->timestamps();
            $t->unique(['child_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_days');
    }
};
