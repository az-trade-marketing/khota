<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('halaqat', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('schedule')->nullable();      // {"days":[6,1,3],"time":"16:00","duration":90}
            $table->string('gender', 10)->default('mixed'); // boys|girls|mixed
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();       // CH-0001
            $table->string('name');
            $table->string('name_normalized')->index();
            $table->date('birth_date')->nullable();
            $table->string('gender', 10)->default('boy'); // boy|girl
            $table->string('photo')->nullable();          // private disk path (96x96 webp)
            $table->foreignId('halaqa_id')->nullable()->constrained('halaqat')->nullOnDelete();
            $table->date('joined_at')->nullable();
            $table->string('status', 20)->default('active'); // active|paused|left
            $table->text('notes')->nullable();
            $table->string('child_pin_hash')->nullable();
            $table->string('plan_direction', 10)->nullable(); // backward|forward (null = dar default)
            $table->unsignedTinyInteger('far_review_daily')->nullable();
            $table->string('suggested_reciter', 60)->nullable();
            $table->json('prefs')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->string('relation', 20)->default('father'); // father|mother|guardian|other
            $table->boolean('is_primary')->default(false);
            $table->boolean('family_teacher')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'child_id']);
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->string('policy_version', 20);
            $table->timestamp('accepted_at');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'child_id', 'policy_version']);
        });

        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('channel', 20)->default('wa_link'); // wa_link|whatsapp_api|manual
            $table->string('purpose', 20)->default('invite');  // invite|reset
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('error_types', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->decimal('cost', 4, 2);
            $table->string('color', 7);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('grade_scale', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->decimal('min_score', 4, 2);
            $table->string('color', 7)->default('#1E6B47');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['grade_scale', 'error_types', 'invites', 'consents', 'guardians', 'children', 'halaqat'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
