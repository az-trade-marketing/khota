<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('mobile', 20)->nullable()->unique()->after('email');
            $table->boolean('is_active')->default(true)->after('password');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
            $table->unsignedSmallInteger('failed_logins')->default(0)->after('password_changed_at');
            $table->timestamp('locked_until')->nullable()->after('failed_logins');
            $table->timestamp('last_login_at')->nullable()->after('locked_until');
            $table->json('prefs')->nullable()->after('last_login_at');
            $table->string('totp_secret')->nullable()->after('prefs');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['mobile', 'is_active', 'must_change_password', 'password_changed_at', 'failed_logins', 'locked_until', 'last_login_at', 'prefs', 'totp_secret']);
        });
    }
};
