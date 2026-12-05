<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insight_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->default('risk_analysis');
            $table->string('status', 20)->default('pending');
            $table->jsonb('result')->nullable();
            // Quantas dicas da IA foram descartadas por citação que não confere.
            $table->unsignedInteger('discarded_count')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'document_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insight_reports');
    }
};
