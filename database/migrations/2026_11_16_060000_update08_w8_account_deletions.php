<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-08 W8 «حذف الحساب والبيانات» (Google Play): request → account stopped at once → purge after the grace days. Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('account_deletions')) {
            return;
        }
        Schema::create('account_deletions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->index();
            $t->string('via', 12);                 // app | web (code)
            $t->timestamp('requested_at');
            $t->timestamp('purge_after');
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamp('done_at')->nullable();
            $t->json('summary')->nullable();       // what was deleted (counts only)
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletions');
    }
};
