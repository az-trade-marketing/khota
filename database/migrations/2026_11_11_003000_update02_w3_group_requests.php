<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-02 W3: public «اطلب مجموعة» requests (owner approves / rejects). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('group_requests')) {
            return;
        }
        Schema::create('group_requests', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10);
            $t->string('name', 120);
            $t->string('area', 120)->nullable();
            $t->string('manager_name', 80);
            $t->string('manager_mobile', 20);
            $t->unsignedSmallInteger('expected_children')->nullable();
            $t->string('status', 10)->default('pending'); // pending|approved|rejected
            $t->string('reason', 300)->nullable();
            $t->foreignId('group_id')->nullable()->constrained('groups')->nullOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->string('ip_hash', 64)->nullable();
            $t->timestamps();
            $t->index('status');
        });
    }

    public function down(): void {}
};
