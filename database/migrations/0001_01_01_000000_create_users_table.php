<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The mobile number is the account. Login is number + 6-digit PIN.
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 11)->unique(); // 09XXXXXXXXX
            $table->string('pin');                 // hashed
            $table->string('role', 16);            // worker | employer | staff
            $table->string('staff_role', 16)->nullable(); // super_admin | verifier | safety
            $table->string('status', 16)->default('active'); // active | suspended | banned
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
