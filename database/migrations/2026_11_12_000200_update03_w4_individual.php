<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-03 W4 «حسابي الفردي»: the learner's own record (self child) + group join links. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('children', 'self_user_id')) {
            Schema::table('children', function (Blueprint $t) {
                $t->foreignId('self_user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            });
        }
        if (! Schema::hasColumn('groups', 'join_token')) {
            Schema::table('groups', function (Blueprint $t) {
                $t->string('join_token', 48)->nullable()->unique();
            });
        }
    }

    public function down(): void {}
};
