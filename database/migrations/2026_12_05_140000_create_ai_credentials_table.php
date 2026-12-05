<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30);
            // Criptografada com a APP_KEY (cast encrypted no model).
            $table->text('api_key');
            $table->string('key_hint', 8);
            $table->string('chat_model')->nullable();
            $table->string('embedding_model')->default('text-embedding-3-small');
            $table->unsignedSmallInteger('embedding_dimensions')->default(1536);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_credentials');
    }
};
