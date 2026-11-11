<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-02 W1 (additive): onboarding group marker + protection, temp-password expiry, prior balance («رصيد سابق»). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('onboard_group', 80)->nullable()->index()->after('prefs');
            $t->boolean('protected')->default(false)->after('onboard_group');
            $t->timestamp('temp_password_expires_at')->nullable()->after('protected');
        });
        Schema::table('children', function (Blueprint $t) {
            $t->string('onboard_group', 80)->nullable()->index();
            $t->boolean('protected')->default(false);
        });
        Schema::table('segments', function (Blueprint $t) {
            $t->boolean('prior_balance')->default(false);
        });
        Schema::create('prior_balance_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $t->unsignedSmallInteger('surah_no');
            $t->unsignedSmallInteger('ayah_from')->default(1);
            $t->unsignedSmallInteger('ayah_to');
            $t->string('level', 10); // strong|review|weak
            $t->foreignId('set_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('set_by_role', 20)->nullable();
            $t->timestamps();
            $t->unique(['child_id', 'surah_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prior_balance_entries');
        Schema::table('segments', fn (Blueprint $t) => $t->dropColumn('prior_balance'));
        Schema::table('children', fn (Blueprint $t) => $t->dropColumn(['onboard_group', 'protected']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['onboard_group', 'protected', 'temp_password_expires_at']));
    }
};
