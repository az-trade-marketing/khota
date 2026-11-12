<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-05 W1: a plan item is done ONLY by an explicit mark (button) or a tasmee that covers it — never by time. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plan_marks')) {
            return;
        }
        Schema::create('plan_marks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $t->unsignedBigInteger('group_id')->nullable()->index();
            $t->date('day');
            $t->string('kind', 12);                         // new | near_review | far_review
            $t->string('item', 40);                         // "{surah}:{from}-{to}"
            $t->string('how', 10);                          // button | tasmee
            $t->unsignedBigInteger('recitation_id')->nullable();
            $t->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();   // null = the child himself (kid session)
            $t->string('marked_role', 12)->nullable();
            $t->timestamp('undone_at')->nullable();
            $t->foreignId('undone_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['child_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_marks');
    }
};
