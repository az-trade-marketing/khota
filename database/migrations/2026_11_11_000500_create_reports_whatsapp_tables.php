<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('week_start');
            $table->date('week_end');
            $table->json('data');
            $table->text('teacher_note')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['child_id', 'week_start']);
        });
        Schema::create('whatsapp_numbers', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('display_number', 20);
            $table->string('phone_number_id', 40);
            $table->text('token');                       // encrypted (cast)
            $table->json('services');                    // ["reports","alerts","otp"]
            $table->json('templates')->nullable();       // {"reports":"weekly_report_ar","alerts":"...","otp":"..."}
            $table->string('lang', 10)->default('ar');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('message_log', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);               // wa_link|wa_api|in_app
            $table->string('service', 20);               // reports|alerts|otp|invite
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('child_id')->nullable()->constrained('children')->nullOnDelete();
            $table->string('to', 30)->nullable();
            $table->string('status', 20);                // prepared|sent|failed
            $table->string('provider_id')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_log');
        Schema::dropIfExists('whatsapp_numbers');
        Schema::dropIfExists('weekly_reports');
    }
};
