<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reciters', function (Blueprint $table) {
            $table->decimal('verified_pct', 5, 2)->default(0)->after('ayat_available');
            $table->json('broken')->nullable()->after('verified_pct');
            $table->timestamp('verified_at')->nullable()->after('broken');
        });
        Schema::create('audio_errors', function (Blueprint $table) {
            $table->id();
            $table->string('reciter', 60)->nullable();
            $table->unsignedSmallInteger('surah_no')->default(0);
            $table->unsignedSmallInteger('ayah_no')->default(0);
            $table->string('quality', 5)->nullable();
            $table->string('code', 40)->nullable();
            $table->string('net', 20)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ua', 160)->nullable();
            $table->timestamps();
            $table->index(['reciter', 'surah_no', 'ayah_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_errors');
        Schema::table('reciters', fn (Blueprint $t) => $t->dropColumn(['verified_pct', 'broken', 'verified_at']));
    }
};
