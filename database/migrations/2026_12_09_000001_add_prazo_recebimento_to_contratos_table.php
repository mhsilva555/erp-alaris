<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->string('regra_recebimento', 30)
                ->default('inicio_contrato')
                ->after('modelo_cobranca');
            $table->unsignedInteger('prazo_recebimento_dias')
                ->nullable()
                ->after('regra_recebimento');
            $table->date('data_recebimento_prevista')
                ->nullable()
                ->after('prazo_recebimento_dias');
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn([
                'regra_recebimento',
                'prazo_recebimento_dias',
                'data_recebimento_prevista',
            ]);
        });
    }
};
