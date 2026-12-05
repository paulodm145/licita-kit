<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radar_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->jsonb('keywords')->default('[]');
            $table->jsonb('excluded_keywords')->default('[]');
            $table->jsonb('ufs')->default('[]');
            $table->jsonb('municipality_codes')->default('[]');
            $table->jsonb('modalities');
            $table->decimal('min_value', 15, 2)->nullable();
            $table->decimal('max_value', 15, 2)->nullable();
            // Busca editais com recebimento de propostas aberto até hoje + N dias.
            $table->unsignedSmallInteger('lookahead_days')->default(30);
            // Expressão cron no fuso de config('radar.timezone').
            $table->string('schedule', 100);
            $table->boolean('notify')->default(true);
            $table->boolean('active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable()->index();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('radar_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('radar_search_id')->constrained()->cascadeOnDelete();
            $table->string('control_number', 60);
            $table->text('title');
            $table->string('organization')->nullable();
            $table->string('uf', 2)->nullable();
            $table->string('city')->nullable();
            $table->string('modality')->nullable();
            $table->decimal('estimated_value', 15, 2)->nullable();
            $table->timestamp('proposals_open_at')->nullable();
            $table->timestamp('proposals_close_at')->nullable();
            $table->text('source_url')->nullable();
            $table->text('pncp_url')->nullable();
            $table->jsonb('payload');
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();

            $table->unique(['radar_search_id', 'control_number']);
            $table->index(['tenant_id', 'proposals_close_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radar_matches');
        Schema::dropIfExists('radar_searches');
    }
};
