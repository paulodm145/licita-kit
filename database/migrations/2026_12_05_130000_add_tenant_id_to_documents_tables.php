<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Editais e trechos passam a pertencer a um tenant. Os trechos também
     * recebem tenant_id direto: a busca vetorial filtra por ele sem join.
     *
     * Bancos de desenvolvimento com editais antigos (sem dono) precisam de
     * migrate:fresh, porque a coluna é obrigatória.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->after('id')->constrained()->cascadeOnDelete();
            $table->index(['tenant_id', 'created_at']);
        });

        Schema::table('document_chunks', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->after('id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('document_chunks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'created_at']);
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
