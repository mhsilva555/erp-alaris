<?php

declare(strict_types=1);

use App\Models\Perfil;
use App\Models\Permissao;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contas_pagar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meio_pagamento_id')
                ->nullable()
                ->constrained('meios_pagamento')
                ->nullOnDelete();
            $table->string('tipo', 10)->default('despesa'); // receita, despesa
            $table->string('categoria', 80);
            $table->string('descricao');
            $table->string('fornecedor_favorecido', 150)->nullable();
            $table->string('numero_documento', 120)->nullable();
            $table->decimal('valor', 12, 2);
            $table->date('data_competencia');
            $table->date('data_vencimento');
            $table->date('data_pagamento')->nullable();
            $table->string('status', 20)->default('pendente'); // pendente, pago, cancelado
            $table->string('tipo_lancamento', 20)->default('unico'); // unico, parcelado, recorrente
            $table->string('grupo_recorrencia_id', 36)->nullable()->index();
            $table->unsignedSmallInteger('parcela_atual')->nullable();
            $table->unsignedSmallInteger('total_parcelas')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index(['data_competencia', 'tipo', 'status'], 'contas_pagar_comp_tipo_status_idx');
            $table->index(['data_vencimento', 'status'], 'contas_pagar_venc_status_idx');
        });

        // Garante que bancos já existentes recebam as permissões do novo módulo ao migrar
        if (Schema::hasTable('permissoes') && Schema::hasTable('perfis') && Schema::hasTable('perfil_permissao')) {
            $catalogoContasPagar = Permissao::catalogoModulos()['contas_pagar'] ?? null;

            if ($catalogoContasPagar) {
                $ids = [];
                foreach ($catalogoContasPagar['permissoes'] as $chave => $dados) {
                    $permissao = Permissao::firstOrCreate(
                        ['chave' => $chave],
                        [
                            'modulo' => 'contas_pagar',
                            'nome' => $dados['nome'],
                            'descricao' => $dados['descricao'] ?? null,
                        ]
                    );
                    $ids[] = $permissao->id;
                }

                $perfisAlvo = Perfil::whereIn('slug', ['admin', 'financeiro'])->get();
                foreach ($perfisAlvo as $perfil) {
                    $perfil->permissoes()->syncWithoutDetaching($ids);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissoes')) {
            Permissao::where('modulo', 'contas_pagar')->delete();
        }

        Schema::dropIfExists('contas_pagar');
    }
};
