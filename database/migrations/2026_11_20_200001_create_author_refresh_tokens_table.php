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
        Schema::create('author_refresh_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('author_id')->constrained('authors')->onDelete('cascade');

            // One login session = one family. Every rotated token keeps the
            // family id, so a reused token can revoke the whole session.
            $table->uuid('family_id');

            // HMAC-SHA256 of the token; the plain token is never stored.
            $table->string('token_hash', 64)->unique();

            // authors.token_version at the time the token was issued
            $table->unsignedInteger('token_version');

            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 30)->nullable();
            $table->foreignId('replaced_by_id')->nullable()->constrained('author_refresh_tokens')->onDelete('set null');

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index('family_id');
            $table->index(['author_id', 'revoked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('author_refresh_tokens');
    }
};
