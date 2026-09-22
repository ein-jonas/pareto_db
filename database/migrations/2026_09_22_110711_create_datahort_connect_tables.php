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
        Schema::create('app_grants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('app_id')->constrained('apps')->cascadeOnDelete();
            $table->string('app_name');
            $table->string('app_url', 2048);
            $table->string('callback_url', 2048);
            $table->string('access_mode', 20);
            $table->json('scopes');
            $table->unsignedBigInteger('max_storage_bytes')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['owner_id', 'app_id']);
        });

        Schema::create('grant_origins', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('grant_id')->constrained('app_grants')->cascadeOnDelete();
            $table->string('origin', 2048);
            $table->json('scopes');
            $table->timestamps();

            $table->unique(['grant_id', 'origin']);
        });

        Schema::create('grant_credentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('grant_id')->constrained('app_grants')->cascadeOnDelete();
            $table->string('credential_type', 20);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('app_name');
            $table->string('app_url', 2048);
            $table->string('callback_url', 2048);
            $table->string('state');
            $table->string('code_challenge', 128);
            $table->json('requested_scopes');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('authorization_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('grant_id')->constrained('app_grants')->cascadeOnDelete();
            $table->char('code_hash', 64)->unique();
            $table->string('code_challenge', 128);
            $table->string('callback_url', 2048);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('authorization_codes');
        Schema::dropIfExists('connect_requests');
        Schema::dropIfExists('grant_credentials');
        Schema::dropIfExists('grant_origins');
        Schema::dropIfExists('app_grants');
    }
};
