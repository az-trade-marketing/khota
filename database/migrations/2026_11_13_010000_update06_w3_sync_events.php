<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-06 W3: every outbox item processed once (uuid) — offline writes replayed safely, any number of times. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sync_events')) {
            return;
        }
        Schema::create('sync_events', function (Blueprint $t) {
            $t->uuid('uuid')->primary();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('child_id')->nullable()->index();
            $t->string('type', 20);
            $t->string('device', 40)->nullable();
            $t->string('status', 12);          // ok | rejected
            $t->string('message', 255)->nullable();
            $t->timestamp('client_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_events');
    }
};
