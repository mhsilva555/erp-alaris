<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimentacoes_financeiras', function (Blueprint $table) {
            $table->foreignId('contrato_parcela_id')
                ->nullable()
                ->after('contrato_id')
                ->constrained('contrato_parcelas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movimentacoes_financeiras', function (Blueprint $table) {
            $table->dropForeign(['contrato_parcela_id']);
            $table->dropColumn('contrato_parcela_id');
        });
    }
};
