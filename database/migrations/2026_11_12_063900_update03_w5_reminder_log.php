<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-03 W5: every reminder sent (type(s), time, clicked) → owner dashboard. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reminder_log')) {
            return;
        }
        Schema::create('reminder_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('types', 120);
            $t->unsignedTinyInteger('pushed')->default(0); // web push deliveries attempted
            $t->string('url', 255);
            $t->timestamp('sent_at')->index();
            $t->timestamp('clicked_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void {}
};
