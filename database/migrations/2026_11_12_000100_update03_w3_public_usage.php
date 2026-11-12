<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-03 W3: public Mushaf usage per day (owner dashboard). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('public_usage')) {
            return;
        }
        Schema::create('public_usage', function (Blueprint $t) {
            $t->date('day')->primary();
            $t->unsignedInteger('visits')->default(0);
            $t->unsignedInteger('audio_requests')->default(0);
            $t->unsignedBigInteger('audio_bytes')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void {}
};
