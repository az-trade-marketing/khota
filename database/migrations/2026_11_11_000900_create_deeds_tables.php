<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deed_items', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name_ar');
            $table->string('category', 12);              // prayer|adhkar|quran|sunnah|good
            $table->string('kind', 10)->default('check'); // prayer (on time / late / missed) | check
            $table->string('icon', 12)->default('star');
            $table->unsignedSmallInteger('points')->default(5);
            $table->unsignedTinyInteger('min_age')->nullable();
            $table->json('days')->nullable();             // Carbon dayOfWeek list; null = every day
            $table->boolean('linked_plan')->default(false); // Quran wird: auto-done when the child recited / listened that day
            $table->text('note')->nullable();             // optional admin text WITH source + reviewer (never AI-written)
            $table->string('note_source')->nullable();
            $table->string('note_reviewer')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('child_deed_prefs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('deed_items')->cascadeOnDelete();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['child_id', 'item_id']);
        });
        Schema::create('deed_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('deed_items')->cascadeOnDelete();
            $table->date('day');
            $table->string('status', 8)->default('done');  // done | late | missed
            $table->string('recorded_by_role', 8);          // child | parent | admin | auto
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['child_id', 'item_id', 'day']);
            $table->index(['child_id', 'day']);
        });
        // optional monthly-evaluation component «العبادات والطاعات», weight 0 by default (admin can enable)
        if (! DB::table('eval_components')->where('key', 'worship')->exists()) {
            DB::table('eval_components')->insert(['key' => 'worship', 'name_ar' => 'العبادات والطاعات', 'weight' => 0, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('eval_components')->where('key', 'worship')->delete();
        Schema::dropIfExists('deed_logs');
        Schema::dropIfExists('child_deed_prefs');
        Schema::dropIfExists('deed_items');
    }
};
