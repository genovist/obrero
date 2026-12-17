<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 11)->index();
            $table->string('purpose', 16); // signup | staff_login
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 11)->index();
            $table->string('kind', 32);
            $table->text('body');
            $table->string('status', 16); // sent | failed | logged
            $table->string('provider_ref')->nullable();
            $table->timestamps();
        });

        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('alias')->nullable();
            $table->string('municipality')->default('Victorias City');
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('trades', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('name_hil');
            // none: anyone; warn: unlicensed allowed with warnings; block: license required
            $table->string('license_rule', 8)->default('none');
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('worker_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('birthday')->nullable();
            $table->foreignId('barangay_id')->nullable()->constrained();
            $table->unsignedTinyInteger('years_experience')->default(0);
            $table->unsignedInteger('daily_rate')->nullable(); // pesos
            $table->text('about')->nullable();
            $table->boolean('available')->default(true);
            $table->boolean('hidden')->default(false);
            // draft | pending | needs_fix | verified | rejected
            $table->string('status', 16)->default('draft');
            $table->string('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('trade_worker_profile', function (Blueprint $table) {
            $table->foreignId('trade_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->primary(['trade_id', 'worker_profile_id']);
        });

        Schema::create('employer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('kind', 16); // household | business
            $table->string('first_name');
            $table->string('last_name');
            $table->string('business_name')->nullable();
            $table->foreignId('barangay_id')->nullable()->constrained();
            $table->string('status', 16)->default('draft');
            $table->string('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // bio_data | clearance | valid_id | business_permit | license | work_photo
            $table->string('type', 24);
            $table->string('path');
            $table->string('mime', 64);
            $table->unsignedInteger('size');
            $table->string('license_number')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('status', 16)->default('pending'); // pending | cleared | returned
            $table->string('reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'type']);
        });

        // Append-only: every time anyone opens an ID or paper photo.
        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viewer_id')->constrained('users');
            $table->foreignId('document_id')->constrained();
            $table->foreignId('subject_id')->constrained('users');
            $table->string('reason');
            $table->boolean('unusual')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('job_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->foreignId('trade_id')->constrained();
            $table->unsignedSmallInteger('workers_needed')->default(1);
            $table->unsignedInteger('daily_rate');
            $table->foreignId('barangay_id')->constrained();
            $table->text('details');
            $table->string('status', 16)->default('open'); // open | closed
            $table->timestamp('boosted_until')->nullable();
            $table->timestamps();
            $table->index(['status', 'trade_id']);
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_id')->constrained('users')->cascadeOnDelete();
            $table->string('stage', 16)->default('new'); // new | shortlisted | agreed | declined
            $table->timestamps();
            $table->unique(['job_post_id', 'worker_id']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('worker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('job_post_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('number_shared')->default(false);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['employer_id', 'worker_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->boolean('scam_warning')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('job_post_id')->nullable()->constrained()->nullOnDelete();
            // unpaid | fee | harassment | unsafe | fake | other
            $table->string('type', 16);
            $table->text('details')->nullable();
            $table->string('status', 16)->default('open'); // open | closed
            $table->text('staff_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reports', 'messages', 'conversations', 'applications', 'job_posts', 'access_logs',
            'documents', 'employer_profiles', 'trade_worker_profile', 'worker_profiles', 'trades',
            'barangays', 'sms_logs', 'otp_codes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
