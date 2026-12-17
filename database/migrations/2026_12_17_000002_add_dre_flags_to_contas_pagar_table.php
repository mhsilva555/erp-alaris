<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contas_pagar', function (Blueprint $table) {
            $table->boolean('ja_contabilizado_dre')
                ->default(false)
                ->after('status');

            $table->index(['data_competencia', 'ja_contabilizado_dre', 'status'], 'contas_pagar_dre_idx');
        });
    }

    public function down(): void
    {
        Schema::table('contas_pagar', function (Blueprint $table) {
            $table->dropIndex('contas_pagar_dre_idx');
            $table->dropColumn('ja_contabilizado_dre');
        });
    }
};
