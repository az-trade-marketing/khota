<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-04 W6: goals editable in place — optional fixed daily amount + pause/resume (additive). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goals', function (Blueprint $t) {
            if (! Schema::hasColumn('goals', 'daily_ayat')) {
                $t->unsignedSmallInteger('daily_ayat')->nullable()->after('days_per_week');
            }
            if (! Schema::hasColumn('goals', 'paused_at')) {
                $t->timestamp('paused_at')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('goals', function (Blueprint $t) {
            $t->dropColumn(['daily_ayat', 'paused_at']);
        });
    }
};
