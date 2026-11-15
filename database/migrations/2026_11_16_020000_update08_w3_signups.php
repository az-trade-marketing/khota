<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-08 W3 open sign-up (no approval) → the owner's review feed «تسجيلات جديدة». Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('signups')) {
            Schema::create('signups', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->index();
                $t->unsignedBigInteger('group_id')->nullable()->index();
                $t->string('type', 16);                 // guardian | family | teacher | mosque | dar | individual
                $t->string('mobile', 20)->nullable();
                $t->string('email', 120)->nullable();
                $t->string('verified_via', 12)->nullable(); // mail | whatsapp
                $t->string('status', 12)->default('new');   // new | reviewed | closed
                $t->text('note')->nullable();
                $t->unsignedBigInteger('reviewed_by')->nullable();
                $t->timestamp('reviewed_at')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('signups');
    }
};
