<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-08 W4 child account (username / PIN / QR), adult confirmation of the child's marks, recordings made by the child. Additive. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $t) {
            if (! Schema::hasColumn('children', 'kid_account')) {
                $t->boolean('kid_account')->default(false);
                $t->string('kid_username', 40)->nullable()->unique();
                $t->string('kid_token_hash', 64)->nullable()->unique();
            }
        });
        Schema::table('plan_marks', function (Blueprint $t) {
            if (! Schema::hasColumn('plan_marks', 'confirmed_at')) {
                $t->timestamp('confirmed_at')->nullable();
                $t->unsignedBigInteger('confirmed_by')->nullable();
            }
        });
        Schema::table('voice_tasmees', function (Blueprint $t) {
            if (! Schema::hasColumn('voice_tasmees', 'by_child')) {
                $t->boolean('by_child')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('children', fn (Blueprint $t) => $t->dropColumn(['kid_account', 'kid_username', 'kid_token_hash']));
        Schema::table('plan_marks', fn (Blueprint $t) => $t->dropColumn(['confirmed_at', 'confirmed_by']));
        Schema::table('voice_tasmees', fn (Blueprint $t) => $t->dropColumn('by_child'));
    }
};
