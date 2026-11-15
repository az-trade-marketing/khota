<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-08 W2 one-time codes (sign-up verification, «نسيت كلمة السر» self-reset). Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('otp_codes')) {
            Schema::create('otp_codes', function (Blueprint $t) {
                $t->id();
                $t->string('purpose', 20);              // signup | reset | contact
                $t->string('destination', 120)->index(); // normalised mobile or lower-case e-mail
                $t->string('channel', 12);               // mail | whatsapp | fake
                $t->string('code_hash', 100);
                $t->unsignedTinyInteger('attempts')->default(0);
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamp('expires_at');
                $t->timestamp('used_at')->nullable();
                $t->string('ip', 45)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
    }
};
