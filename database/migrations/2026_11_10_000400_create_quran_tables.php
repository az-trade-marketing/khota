<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surahs', function (Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary();   // 1..114
            $table->string('name_ar', 40);
            $table->string('name_normalized', 40)->index();
            $table->string('name_en', 40)->nullable();
            $table->unsignedSmallInteger('ayat_count');
            $table->string('revelation', 10);               // Meccan|Medinan
            $table->unsignedSmallInteger('rev_order')->nullable();
            $table->unsignedInteger('start_index');          // 0-based global ayah index (Tanzil "start")
            $table->unsignedSmallInteger('page_start');
            $table->unsignedSmallInteger('page_end');
            $table->unsignedTinyInteger('juz_start');
            $table->unsignedInteger('word_count')->default(0);
        });

        Schema::create('ayat', function (Blueprint $table) {
            $table->id();                                    // 1..6236 global index
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_no');
            $table->text('text_uthmani');
            $table->unsignedSmallInteger('text_offset')->default(0);   // codepoint index where the ayah proper starts (after a basmala prefix)
            $table->unsignedSmallInteger('page');
            $table->unsignedTinyInteger('juz');
            $table->unsignedSmallInteger('hizb_quarter');    // 1..240
            $table->unsignedSmallInteger('word_count')->default(0);
            $table->unique(['surah_no', 'ayah_no']);
            $table->index('page');
            $table->index('juz');
        });

        Schema::create('ayah_words', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('surah_no');
            $table->unsignedSmallInteger('ayah_no');
            $table->unsignedSmallInteger('word_no');         // 1..n
            $table->string('text', 191);
            $table->unsignedInteger('char_start');           // offsets (chars, UTF-8 codepoints) in the stored ayah text
            $table->unsignedInteger('char_end');             // exclusive
            $table->unsignedSmallInteger('token_from');      // 0-based raw token indices of the FULL stored text
            $table->unsignedSmallInteger('token_to');
            $table->boolean('has_waqf')->default(false);
            $table->unsignedSmallInteger('page');
            $table->unique(['surah_no', 'ayah_no', 'word_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ayah_words');
        Schema::dropIfExists('ayat');
        Schema::dropIfExists('surahs');
    }
};
