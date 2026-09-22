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
        Schema::create('records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->string('type', 100);
            $table->string('slug', 100)->nullable();
            $table->json('attributes');
            $table->string('visibility', 20)->default('private');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'collection_id', 'type']);
            $table->index(['collection_id', 'updated_at']);
            $table->unique(['collection_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('records');
    }
};
