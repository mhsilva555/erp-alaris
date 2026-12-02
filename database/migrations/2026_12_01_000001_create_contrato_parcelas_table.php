<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contrato_parcelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_id')->constrained('contratos')->cascadeOnDelete();
            $table->unsignedInteger('numero_parcela');
            $table->string('descricao', 255)->nullable();
            $table->decimal('valor', 10, 2);
            $table->date('data_vencimento');
            $table->timestamps();

            $table->index(['contrato_id', 'data_vencimento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contrato_parcelas');
    }
};
