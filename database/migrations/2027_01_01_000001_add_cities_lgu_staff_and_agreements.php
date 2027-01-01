<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cities, their own LGU and barangay staff (invited by email), and a record of
 * which version of the terms and privacy notice each person accepted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('province', 80)->nullable();
            $table->timestamps();
        });

        Schema::table('barangays', function (Blueprint $table) {
            $table->foreignId('city_id')->nullable()->constrained();
        });

        Schema::table('users', function (Blueprint $table) {
            // Only LGU staff have these. staff_role is then city_admin, lgu or barangay.
            $table->string('name', 100)->nullable();
            $table->string('position', 80)->nullable();
            $table->string('email', 120)->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->foreignId('city_id')->nullable()->constrained();
            $table->foreignId('barangay_id')->nullable()->constrained();
            // The latest legal version this person accepted. Null: accepted before versions were recorded.
            $table->string('agreed_version', 20)->nullable();
        });

        Schema::create('staff_invitations', function (Blueprint $table) {
            $table->id();
            $table->string('email', 120)->index();
            $table->string('name', 100);
            $table->string('position', 80);
            $table->string('staff_role', 16); // city_admin | lgu | barangay
            $table->foreignId('city_id')->constrained();
            $table->foreignId('barangay_id')->nullable()->constrained();
            $table->foreignId('invited_by')->constrained('users');
            // Set when the link is a new password for someone who already has an account.
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        // Append-only: who accepted which document, in which version, and when.
        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('document', 16); // terms | privacy
            $table->string('version', 20);
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'document']);
        });

        // Sites that already have Victorias City's barangays. New sites get the city from DatabaseSeeder.
        foreach (DB::table('barangays')->distinct()->pluck('municipality') as $name) {
            $id = DB::table('cities')->insertGetId(['name' => $name, 'province' => 'Negros Occidental', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('barangays')->where('municipality', $name)->update(['city_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agreements');
        Schema::dropIfExists('staff_invitations');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropConstrainedForeignId('city_id');
            $table->dropConstrainedForeignId('barangay_id');
            $table->dropColumn(['name', 'position', 'email', 'email_verified_at', 'agreed_version']);
        });
        Schema::table('barangays', fn (Blueprint $table) => $table->dropConstrainedForeignId('city_id'));
        Schema::dropIfExists('cities');
    }
};
