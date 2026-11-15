<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-08 W5 «اقتراح / شكوى / مشكلة» — from anyone (guests too), optional photo, owner inbox + reply. Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('feedback')) {
            return;
        }
        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();                 // outbox idempotency
            $t->foreignId('user_id')->nullable()->index();
            $t->unsignedBigInteger('group_id')->nullable()->index();
            $t->string('type', 20);                     // suggestion | complaint | problem
            $t->text('message');
            $t->string('name', 80)->nullable();         // guests
            $t->string('contact', 120)->nullable();     // guests: mobile or e-mail (optional)
            $t->string('image_path')->nullable();       // private disk
            $t->json('meta')->nullable();               // version, page, device, viewport
            $t->string('status', 12)->default('new');   // new | seen | solved
            $t->text('reply')->nullable();
            $t->foreignId('replied_by')->nullable();
            $t->timestamp('replied_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
