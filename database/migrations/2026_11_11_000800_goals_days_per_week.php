<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goals', function (Blueprint $table) {
            $table->unsignedTinyInteger('days_per_week')->nullable()->after('due_date');
            $table->string('created_role', 10)->nullable()->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('goals', fn (Blueprint $t) => $t->dropColumn(['days_per_week', 'created_role']));
    }
};
