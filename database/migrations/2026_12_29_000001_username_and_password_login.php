<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log in with a username and password. The mobile number becomes optional,
 * because not everyone has one. A relative's number can be added instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('pin', 'password');
            $table->renameColumn('pin_must_change', 'password_must_change');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 20)->nullable()->unique()->after('id');
            $table->char('phone', 11)->nullable()->change();
            $table->string('recovery_code')->nullable()->after('password');
            $table->string('contact_name', 60)->nullable()->after('phone_verified_at');
            $table->char('contact_phone', 11)->nullable()->after('contact_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'recovery_code', 'contact_name', 'contact_phone']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('password', 'pin');
            $table->renameColumn('password_must_change', 'pin_must_change');
        });
    }
};
