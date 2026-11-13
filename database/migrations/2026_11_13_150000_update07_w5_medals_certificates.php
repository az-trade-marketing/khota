<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-07 W5 — medals earned + certificates issued (additive). The medal catalogue is config/medals.php (+ overrides in settings). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('child_medals')) {
            Schema::create('child_medals', function (Blueprint $t) {
                $t->id();
                $t->foreignId('child_id')->index();
                $t->string('medal_key', 40);
                $t->unsignedBigInteger('group_id')->nullable()->index();
                $t->timestamp('awarded_at');
                $t->unsignedBigInteger('certificate_id')->nullable();
                $t->timestamps();
                $t->unique(['child_id', 'medal_key']);
            });
        }
        if (! Schema::hasTable('certificates')) {
            Schema::create('certificates', function (Blueprint $t) {
                $t->id();
                $t->string('code', 24)->nullable()->unique();
                $t->foreignId('child_id')->index();
                $t->unsignedBigInteger('group_id')->nullable()->index();
                $t->string('kind', 16);                 // medal | surah | juz | khatm
                $t->string('medal_key', 40)->nullable();
                $t->string('achievement', 160);          // «جزء عمّ كاملًا» / «سورة الملك»
                $t->json('detail')->nullable();         // {surah|juz|surahs|count}
                $t->string('grade', 40)->nullable();
                $t->decimal('avg_score', 4, 2)->nullable();
                $t->string('style', 10)->default('formal'); // formal | kids
                $t->string('teacher_name', 120)->nullable();
                $t->string('manager_name', 120)->nullable();
                $t->timestamp('issued_at');
                $t->unsignedBigInteger('issued_by')->nullable(); // null = automatic
                $t->timestamp('revoked_at')->nullable();
                $t->timestamps();
                $t->unique(['child_id', 'kind', 'achievement']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('child_medals');
        Schema::dropIfExists('certificates');
    }
};
