<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username', 30)->unique();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // student | alumni | admin
            $table->string('role', 20)->default('student')->index();
            // pending | approved | rejected (registration review)
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // Profile
            $table->string('student_id', 30)->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable()->index();
            $table->string('major', 100)->nullable()->index();
            $table->string('company', 150)->nullable()->index();
            $table->string('position', 150)->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->text('bio')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('linkedin_url')->nullable();
            $table->boolean('open_to_mentoring')->default(false);
            // Per-field visibility: {"email": true, "phone": false, ...}
            $table->json('privacy')->nullable();
            // Directory search text built from public fields only, so hidden
            // fields can never be matched by a search (see User::buildSearchText()).
            $table->text('search_text')->nullable();

            $table->rememberToken();
            $table->timestamps();

            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->fullText('search_text');
            }
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
