<?php

declare(strict_types=1);

use App\Models\Cliente;
use App\Models\ContaPagar;
use App\Models\Contrato;
use App\Models\MeioPagamento;
use App\Models\MovimentacaoFinanceira;
use App\Models\Perfil;
use App\Models\User;
use App\Models\Visita;
use Carbon\Carbon;
use Database\Seeders\MeioPagamentoSeeder;
use Database\Seeders\PerfilPermissaoSeeder;

test('admin e perfil financeiro acessam contas a pagar enquanto tecnico e bloqueado', function () {
    $this->seed(PerfilPermissaoSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $perfilFinanceiro = Perfil::where('slug', 'financeiro')->firstOrFail();
    $userFinanceiro = User::factory()->create([
        'role' => 'financeiro',
        'perfil_id' => $perfilFinanceiro->id,
    ]);
    $tecnico = User::factory()->create(['role' => User::ROLE_TECNICO]);

    $this->actingAs($admin)->get(route('contas-pagar.index'))->assertOk();
    $this->actingAs($userFinanceiro)->get(route('contas-pagar.index'))->assertOk();
    $this->actingAs($tecnico)->get(route('contas-pagar.index'))->assertForbidden();
});

test('respeita permissoes granulares de contas a pagar no backend e na view', function () {
    $this->seed(PerfilPermissaoSeeder::class);

    $perfilSomenteVer = Perfil::create(['nome' => 'Leitor Contas', 'slug' => 'leitor_contas']);
    $perfilSomenteVer->sincronizarPermissoes(['contas_pagar.ver']);

    $usuario = User::factory()->create([
        'role' => 'leitor_contas',
        'perfil_id' => $perfilSomenteVer->id,
    ]);

    $conta = ContaPagar::create([
        'tipo' => ContaPagar::TIPO_DESPESA,
        'categoria' => 'boletos',
        'descricao' => 'Boleto Teste Permissão',
        'valor' => 245.50,
        'data_competencia' => now()->toDateString(),
        'data_vencimento' => now()->toDateString(),
        'status' => ContaPagar::STATUS_PENDENTE,
    ]);

    // Pode visualizar a tela, mas não vê valores financeiros nem botões de ação
    $resp = $this->actingAs($usuario)->get(route('contas-pagar.index'));
    $resp->assertOk();
    $resp->assertSee('Boleto Teste Permissão');
    $resp->assertDontSee('245,50');
    $resp->assertDontSee('Saldo Realizado');
    $resp->assertDontSee('Novo Lançamento');

    // Bloqueia ações sem permissão
    $this->actingAs($usuario)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => 'boletos',
        'descricao' => 'Tentativa',
        'valor' => 10,
        'data_competencia' => now()->toDateString(),
        'status' => 'pendente',
    ])->assertForbidden();

    $this->actingAs($usuario)->patch(route('contas-pagar.update', $conta), [
        'tipo' => 'despesa',
        'categoria' => 'boletos',
        'descricao' => 'Alterada',
        'valor' => 10,
        'data_competencia' => now()->toDateString(),
        'status' => 'pendente',
    ])->assertForbidden();

    $this->actingAs($usuario)->patch(route('contas-pagar.status', $conta), [
        'status' => 'pago',
    ])->assertForbidden();

    $this->actingAs($usuario)->delete(route('contas-pagar.destroy', $conta))
        ->assertForbidden();

    $this->actingAs($usuario)->post(route('contas-pagar.acoes-massa'), [
        'acao' => 'liquidar',
        'ids' => [$conta->id],
    ])->assertForbidden();
});

test('cadastra despesas e receitas gerais com categoria personalizada fornecedor boleto e calcula kpis sem vazar para fluxo de caixa', function () {
    $this->seed([PerfilPermissaoSeeder::class, MeioPagamentoSeeder::class]);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $boleto = MeioPagamento::where('codigo', 'boleto')->firstOrFail();
    $pix = MeioPagamento::where('codigo', 'pix')->firstOrFail();

    $mesAtual = now()->format('Y-m');
    $hoje = now()->toDateString();

    // 1. Despesa pendente (boleto de energia)
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => 'energia_agua_internet',
        'descricao' => 'Conta de Energia Matriz',
        'fornecedor_favorecido' => 'Equatorial Energia',
        'meio_pagamento_id' => $boleto->id,
        'numero_documento' => '34191.79001 01043.510047',
        'valor' => 450.00,
        'data_competencia' => $hoje,
        'data_vencimento' => $hoje,
        'status' => 'pendente',
        'observacoes' => 'Vence hoje sem multa',
    ])->assertRedirect();

    // 2. Despesa paga com categoria personalizada (material)
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => '__custom__',
        'categoria_personalizada' => 'Material de Limpeza',
        'descricao' => 'Compra de EPIs e Desinfetantes',
        'fornecedor_favorecido' => 'Distribuidora Norte',
        'meio_pagamento_id' => $pix->id,
        'valor' => 150.00,
        'data_competencia' => $hoje,
        'data_vencimento' => $hoje,
        'status' => 'pago',
    ])->assertRedirect();

    // 3. Receita paga (reembolso)
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'receita',
        'categoria' => 'reembolsos',
        'descricao' => 'Reembolso de Frete Fornecedor',
        'fornecedor_favorecido' => 'Transportadora Rápida',
        'valor' => 200.00,
        'data_competencia' => $hoje,
        'data_vencimento' => $hoje,
        'status' => 'pago',
    ])->assertRedirect();

    // Saldo realizado: +200 - 150 = 50,00 | Saldo projetado: +200 - (150 + 450) = -400,00
    $resp = $this->actingAs($admin)->get(route('contas-pagar.index', ['mes' => $mesAtual]));
    $resp->assertOk();
    $resp->assertSee('Conta de Energia Matriz');
    $resp->assertSee('Equatorial Energia');
    $resp->assertSee('34191.79001 01043.510047');
    $resp->assertSee('Material de Limpeza');
    $resp->assertSee('Reembolso de Frete Fornecedor');
    $resp->assertSee('R$ 50,00');
    $resp->assertSee('R$ -400,00');

    // Isolamento total com Fluxo de Caixa, mas integrado ao DRE
    expect(MovimentacaoFinanceira::count())->toBe(0);

    $respFluxo = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => $mesAtual]));
    $respFluxo->assertOk();
    $respFluxo->assertDontSee('Conta de Energia Matriz');
    $respFluxo->assertDontSee('Equatorial Energia');

    // No DRE: despesas de Contas a Pagar (450 + 150 = 600,00) + receita avulsa (200,00) = Resultado Líquido -400,00
    $respDre = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => $mesAtual]));
    $respDre->assertOk();
    $respDre->assertSee('Abatendo R$ 600,00 gerais');
    $respDre->assertSee('+ R$ 200,00 receitas (Contas a Pagar)');
    $respDre->assertSee('R$ -400,00');
});

test('gera lancamentos parcelados dividindo centavos exatos e recorrentes respeitando dia 31 em fevereiro', function () {
    $this->seed(PerfilPermissaoSeeder::class);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    // 1. Compra parcelada em 3x de R$ 100,00 dividida (33.34 + 33.33 + 33.33 = 100.00) começando em 31/01/2026
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => 'materiais_insumos',
        'descricao' => 'Compra de Pulverizador',
        'fornecedor_favorecido' => 'Casa Agro',
        'valor' => 100.00,
        'data_competencia' => '2026-01-31',
        'data_vencimento' => '2026-01-31',
        'status' => 'pago',
        'tipo_lancamento' => 'parcelado',
        'total_parcelas' => 3,
        'modo_valor_parcelado' => 'dividir',
    ])->assertRedirect();

    $parcelas = ContaPagar::where('descricao', 'like', 'Compra de Pulverizador%')
        ->orderBy('parcela_atual')
        ->get();

    expect($parcelas)->toHaveCount(3);
    expect($parcelas[0]->grupo_recorrencia_id)->not->toBeNull();
    expect($parcelas->pluck('grupo_recorrencia_id')->unique())->toHaveCount(1);

    // Soma exata e datas seguras (31/01 -> 28/02 -> 31/03)
    expect((float) $parcelas[0]->valor)->toBe(33.34);
    expect($parcelas[0]->data_vencimento->toDateString())->toBe('2026-01-31');
    expect($parcelas[0]->status)->toBe(ContaPagar::STATUS_PAGO);

    expect((float) $parcelas[1]->valor)->toBe(33.33);
    expect($parcelas[1]->data_vencimento->toDateString())->toBe('2026-02-28');
    expect($parcelas[1]->status)->toBe(ContaPagar::STATUS_PENDENTE);
    expect($parcelas[1]->data_pagamento)->toBeNull();

    expect((float) $parcelas[2]->valor)->toBe(33.33);
    expect($parcelas[2]->data_vencimento->toDateString())->toBe('2026-03-31');
    expect($parcelas[2]->status)->toBe(ContaPagar::STATUS_PENDENTE);

    // 2. Despesa recorrente de Aluguel R$ 1.200,00 por 4 meses
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => 'aluguel_condominio',
        'descricao' => 'Aluguel Galpão',
        'valor' => 1200.00,
        'data_competencia' => '2026-05-10',
        'data_vencimento' => '2026-05-10',
        'status' => 'pendente',
        'tipo_lancamento' => 'recorrente',
        'total_parcelas' => 4,
    ])->assertRedirect();

    $recorrentes = ContaPagar::where('descricao', 'like', 'Aluguel Galpão%')
        ->orderBy('parcela_atual')
        ->get();

    expect($recorrentes)->toHaveCount(4);
    expect($recorrentes->every(fn ($c) => (float) $c->valor === 1200.00))->toBeTrue();
    expect($recorrentes->pluck('data_vencimento')->map->toDateString()->all())->toBe([
        '2026-05-10',
        '2026-06-10',
        '2026-07-10',
        '2026-08-10',
    ]);
});

test('atualiza conta individual ou em grupo para pendentes e gerencia status e acoes em massa', function () {
    $this->seed(PerfilPermissaoSeeder::class);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $grupoId = 'grupo-teste-123';
    $p1 = ContaPagar::create([
        'tipo' => ContaPagar::TIPO_DESPESA,
        'categoria' => 'boletos',
        'descricao' => 'Internet Fibra (1/3)',
        'fornecedor_favorecido' => 'Operadora X',
        'valor' => 100.00,
        'data_competencia' => '2026-12-10',
        'data_vencimento' => '2026-12-10',
        'data_pagamento' => '2026-12-10',
        'status' => ContaPagar::STATUS_PAGO,
        'tipo_lancamento' => ContaPagar::LANCAMENTO_RECORRENTE,
        'grupo_recorrencia_id' => $grupoId,
        'parcela_atual' => 1,
        'total_parcelas' => 3,
    ]);

    $p2 = ContaPagar::create([
        'tipo' => ContaPagar::TIPO_DESPESA,
        'categoria' => 'boletos',
        'descricao' => 'Internet Fibra (2/3)',
        'fornecedor_favorecido' => 'Operadora X',
        'valor' => 100.00,
        'data_competencia' => '2027-01-10',
        'data_vencimento' => '2027-01-10',
        'status' => ContaPagar::STATUS_PENDENTE,
        'tipo_lancamento' => ContaPagar::LANCAMENTO_RECORRENTE,
        'grupo_recorrencia_id' => $grupoId,
        'parcela_atual' => 2,
        'total_parcelas' => 3,
    ]);

    $p3 = ContaPagar::create([
        'tipo' => ContaPagar::TIPO_DESPESA,
        'categoria' => 'boletos',
        'descricao' => 'Internet Fibra (3/3)',
        'fornecedor_favorecido' => 'Operadora X',
        'valor' => 100.00,
        'data_competencia' => '2027-02-10',
        'data_vencimento' => '2027-02-10',
        'status' => ContaPagar::STATUS_PENDENTE,
        'tipo_lancamento' => ContaPagar::LANCAMENTO_RECORRENTE,
        'grupo_recorrencia_id' => $grupoId,
        'parcela_atual' => 3,
        'total_parcelas' => 3,
    ]);

    // Atualiza P2 propagando novo valor para demais pendentes do grupo (P3), sem alterar P1 (já paga)
    $this->actingAs($admin)->patch(route('contas-pagar.update', $p2), [
        'tipo' => 'despesa',
        'categoria' => 'energia_agua_internet',
        'descricao' => 'Internet Fibra (2/3)',
        'fornecedor_favorecido' => 'Operadora Y',
        'valor' => 129.90,
        'data_competencia' => '2027-01-10',
        'data_vencimento' => '2027-01-15',
        'status' => 'pendente',
        'aplicar_grupo_pendentes' => '1',
    ])->assertSessionHas('sucesso');

    expect((float) $p1->fresh()->valor)->toBe(100.00);
    expect($p1->fresh()->fornecedor_favorecido)->toBe('Operadora X');

    expect((float) $p2->fresh()->valor)->toBe(129.90);
    expect($p2->fresh()->data_vencimento->toDateString())->toBe('2027-01-15');
    expect($p2->fresh()->fornecedor_favorecido)->toBe('Operadora Y');

    expect((float) $p3->fresh()->valor)->toBe(129.90);
    expect($p3->fresh()->categoria)->toBe('energia_agua_internet');
    expect($p3->fresh()->fornecedor_favorecido)->toBe('Operadora Y');
    expect($p3->fresh()->data_vencimento->toDateString())->toBe('2027-02-10'); // mantém a própria data

    // Ações em massa: liquidar P2 e P3, depois reabrir P2 e excluir P3
    $this->actingAs($admin)->post(route('contas-pagar.acoes-massa'), [
        'acao' => 'liquidar',
        'ids' => [$p2->id, $p3->id],
    ])->assertSessionHas('sucesso');

    expect($p2->fresh()->status)->toBe(ContaPagar::STATUS_PAGO);
    expect($p2->fresh()->data_pagamento)->not->toBeNull();
    expect($p3->fresh()->status)->toBe(ContaPagar::STATUS_PAGO);

    $this->actingAs($admin)->post(route('contas-pagar.acoes-massa'), [
        'acao' => 'reabrir',
        'ids' => [$p2->id],
    ])->assertSessionHas('sucesso');

    expect($p2->fresh()->status)->toBe(ContaPagar::STATUS_PENDENTE);
    expect($p2->fresh()->data_pagamento)->toBeNull();

    $this->actingAs($admin)->post(route('contas-pagar.acoes-massa'), [
        'acao' => 'excluir',
        'ids' => [$p3->id],
    ])->assertSessionHas('sucesso');

    expect(ContaPagar::find($p3->id))->toBeNull();
});

test('filtra contas vencidas vence hoje e expoe resumo preparado para integracao futura com dre', function () {
    $this->seed(PerfilPermissaoSeeder::class);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $ontem = now()->subDays(3)->toDateString();
    $hoje = now()->toDateString();
    $amanha = now()->addDays(2)->toDateString();

    ContaPagar::create([
        'tipo' => ContaPagar::TIPO_DESPESA,
        'categoria' => 'boletos',
        'descricao' => 'Boleto Atrasado XYZ',
        'fornecedor_favorecido' => 'Fornecedor Atrasado',
        'valor' => 300.00,
        'data_competencia' => $ontem,
        'data_vencimento' => $ontem,
        'status' => ContaPagar::STATUS_PENDENTE,
    ]);

    ContaPagar::create([
        'tipo' => ContaPagar::TIPO_DESPESA,
        'categoria' => 'materiais_insumos',
        'descricao' => 'Boleto Vence Hoje ABC',
        'valor' => 120.00,
        'data_competencia' => $hoje,
        'data_vencimento' => $hoje,
        'status' => ContaPagar::STATUS_PENDENTE,
    ]);

    ContaPagar::create([
        'tipo' => ContaPagar::TIPO_RECEITA,
        'categoria' => 'outras_receitas',
        'descricao' => 'Receita Avulsa Paga',
        'valor' => 500.00,
        'data_competencia' => $hoje,
        'data_vencimento' => $amanha,
        'data_pagamento' => $hoje,
        'status' => ContaPagar::STATUS_PAGO,
    ]);

    ContaPagar::create([
        'tipo' => ContaPagar::TIPO_DESPESA,
        'categoria' => 'boletos',
        'descricao' => 'Conta Cancelada Ignorada DRE',
        'valor' => 999.00,
        'data_competencia' => $hoje,
        'data_vencimento' => $hoje,
        'status' => ContaPagar::STATUS_CANCELADO,
    ]);

    // Filtro de vencidas
    $respVencidas = $this->actingAs($admin)->get(route('contas-pagar.index', [
        'situacao_vencimento' => 'vencidas',
        'todos_meses' => 1,
    ]));
    $respVencidas->assertOk();
    $respVencidas->assertSee('Boleto Atrasado XYZ');
    $respVencidas->assertSee('Vencida há 3 dias');
    $respVencidas->assertDontSee('Boleto Vence Hoje ABC');

    // Filtro vence hoje
    $respHoje = $this->actingAs($admin)->get(route('contas-pagar.index', [
        'situacao_vencimento' => 'vence_hoje',
        'todos_meses' => 1,
    ]));
    $respHoje->assertOk();
    $respHoje->assertSee('Boleto Vence Hoje ABC');
    $respHoje->assertSee('Vence hoje');
    $respHoje->assertDontSee('Boleto Atrasado XYZ');

    // Contrato estruturado para futura integração com DRE (por competência, ignorando canceladas)
    $inicio = Carbon::now()->subDays(10);
    $fim = Carbon::now()->addDays(10);
    $resumoDre = ContaPagar::resumoParaDre($inicio, $fim);

    expect($resumoDre['despesas_competencia'])->toBe(420.0);
    expect($resumoDre['despesas_pagas'])->toBe(0.0);
    expect($resumoDre['despesas_pendentes'])->toBe(420.0);
    expect($resumoDre['receitas_competencia'])->toBe(500.0);
    expect($resumoDre['receitas_pagas'])->toBe(500.0);
    expect($resumoDre['resultado_competencia'])->toBe(80.0);
    expect($resumoDre['por_categoria'])->toHaveCount(3);
});

test('filtra por busca categoria meio de pagamento eixo de competencia e valida entradas invalidas', function () {
    $this->seed([PerfilPermissaoSeeder::class, MeioPagamentoSeeder::class]);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $pix = MeioPagamento::where('codigo', 'pix')->firstOrFail();

    ContaPagar::create([
        'meio_pagamento_id' => $pix->id,
        'tipo' => ContaPagar::TIPO_DESPESA,
        'categoria' => 'combustivel_manutencao',
        'descricao' => 'Abastecimento Frota',
        'fornecedor_favorecido' => 'Posto Avenida',
        'numero_documento' => 'NF-9988',
        'valor' => 180.00,
        'data_competencia' => '2026-08-25',
        'data_vencimento' => '2026-09-05',
        'status' => ContaPagar::STATUS_PENDENTE,
    ]);

    // Filtrando pelo eixo de competência em agosto/2026 deve encontrar o lançamento cujo vencimento é setembro
    $respComp = $this->actingAs($admin)->get(route('contas-pagar.index', [
        'mes' => '2026-08',
        'campo_data' => 'competencia',
        'busca' => 'NF-9988',
        'meio_pagamento_id' => $pix->id,
        'categoria' => 'combustivel_manutencao',
    ]));
    $respComp->assertOk();
    $respComp->assertSee('Abastecimento Frota');
    $respComp->assertSee('Posto Avenida');
    $respComp->assertSee('Totais dos lançamentos filtrados (1):');

    // Validações de formulário: categoria personalizada vazia e divisão abaixo de 1 centavo por parcela
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => '__custom__',
        'categoria_personalizada' => '   ',
        'descricao' => 'Inválida',
        'valor' => 50,
        'data_competencia' => '2026-08-01',
        'status' => 'pendente',
    ])->assertSessionHasErrors('categoria_personalizada');

    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => 'boletos',
        'descricao' => 'Parcela menor que 1 centavo',
        'valor' => 0.02,
        'data_competencia' => '2026-08-01',
        'status' => 'pendente',
        'tipo_lancamento' => 'parcelado',
        'total_parcelas' => 3,
        'modo_valor_parcelado' => 'dividir',
    ])->assertSessionHasErrors('valor');

    // Tela de edição de perfis exibe o novo módulo Contas a Pagar
    $perfilFinanceiro = Perfil::where('slug', 'financeiro')->firstOrFail();
    $this->actingAs($admin)->get(route('perfis.edit', $perfilFinanceiro))
        ->assertOk()
        ->assertSee('Contas a Pagar & Despesas Gerais')
        ->assertSee('contas_pagar.ver');
});

test('integra contas a pagar ao dre evitando dupla deducao de impostos ja apurados em nfs de os e contratos', function () {
    $this->seed(PerfilPermissaoSeeder::class);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Cliente NF DRE',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $mes = '2026-10';
    $dataRef = '2026-10-15';

    // 1. Contrato ativo com NF (14% sobre R$ 1.000,00 = R$ 140,00 em Tributos / NF -> Lucro Bruto = R$ 860,00)
    Contrato::create([
        'numero' => 'CTR-DRE-IMP-01',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_INDETERMINADO,
        'data_inicio' => '2026-10-01',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'dia_preferencial' => 15,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
        'valor_total' => 1000.00,
        'exige_nota_fiscal' => true,
        'percentual_imposto' => 14.00,
        'custo_diaria_padrao' => 0.00,
        'custo_deslocamento_padrao' => 0.00,
    ]);

    // 2. O.S. avulsa concluída com NF (10% sobre R$ 500,00 = R$ 50,00 -> soma ao Lucro Bruto: +450,00 => Total Lucro Bruto = 1.310,00)
    Visita::create([
        'cliente_id' => $cliente->id,
        'data_hora' => '2026-10-15 10:00:00',
        'status' => Visita::STATUS_CONCLUIDA,
        'tipo_visita' => Visita::TIPO_VISITA_EXECUCAO,
        'tipo_servico' => Visita::TIPO_SERVICO_CONTROLE_PRAGAS,
        'valor_cobrado' => 500.00,
        'custo_produtos' => 0.00,
        'custo_mao_de_obra' => 0.00,
        'custo_deslocamento' => 0.00,
        'gastos_adicionais' => 0.00,
        'exige_nota_fiscal' => true,
        'percentual_imposto' => 10.00,
        'valor_imposto' => 50.00,
        'lucro_bruto' => 450.00,
    ]);

    // 3. Guia de DAS/ISS lançada manualmente na categoria tributos_nf_faturamento (auto-marcada fora do DRE)
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => 'tributos_nf_faturamento',
        'descricao' => 'Guia DAS Outubro (NFs)',
        'valor' => 190.00,
        'data_competencia' => $dataRef,
        'data_vencimento' => '2026-11-20',
        'status' => 'pendente',
    ])->assertRedirect();

    $das = ContaPagar::where('descricao', 'Guia DAS Outubro (NFs)')->firstOrFail();
    expect($das->ja_contabilizado_dre)->toBeTrue();

    // 4. Imposto patrimonial (IPTU) com flag desmarcada -> DEVE abater o Resultado Líquido
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => 'impostos_taxas',
        'descricao' => 'IPTU Sede',
        'valor' => 110.00,
        'data_competencia' => $dataRef,
        'data_vencimento' => $dataRef,
        'status' => 'pago',
        'ja_contabilizado_dre_presente' => '1',
    ])->assertRedirect();

    // 5. Conta administrativa normal (Aluguel) -> DEVE abater o Resultado Líquido
    $this->actingAs($admin)->post(route('contas-pagar.store'), [
        'tipo' => 'despesa',
        'categoria' => 'aluguel_condominio',
        'descricao' => 'Aluguel Escritório',
        'valor' => 200.00,
        'data_competencia' => $dataRef,
        'data_vencimento' => $dataRef,
        'status' => 'pendente',
        'ja_contabilizado_dre_presente' => '1',
    ])->assertRedirect();

    // Despesas gerais no DRE = 110 + 200 = R$ 310,00 (excluiu R$ 190,00 da Guia DAS para não duplicar)
    // Lucro Bruto = (1000 - 140) + (500 - 50) = 1.310,00
    // Resultado Líquido = 1.310,00 - 310,00 = R$ 1.000,00
    $respDre = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => $mes]));
    $respDre->assertOk();
    $respDre->assertSee('R$ 1.310,00');
    $respDre->assertSee('Abatendo R$ 310,00 gerais');
    $respDre->assertSee('R$ 1.000,00');
    $respDre->assertSee('Proteção contra dupla dedução');
    $respDre->assertSee('R$ 190,00');
    $respDre->assertSee('Aluguel & Condomínio');
    $respDre->assertSee('Impostos, Tributos & Taxas');

    // PDF também renderiza sem erros com o bloco do Contas a Pagar e aviso anti-duplicidade
    $respPdf = $this->actingAs($admin)->get(route('financeiro.relatorio.pdf', ['mes' => $mes]));
    $respPdf->assertOk();
    $respPdf->assertHeader('content-type', 'application/pdf');

    // Na tela de Contas a Pagar, a Guia DAS continua visível normalmente com o badge informativo
    $respContas = $this->actingAs($admin)->get(route('contas-pagar.index', ['mes' => '2026-11']));
    $respContas->assertOk();
    $respContas->assertSee('Guia DAS Outubro (NFs)');
    $respContas->assertSee('Já apurado NF (fora do DRE)');

    // Ao editar e desmarcar explicitamente a proteção, o lançamento passa a abater no DRE
    $this->actingAs($admin)->patch(route('contas-pagar.update', $das), [
        'tipo' => 'despesa',
        'categoria' => 'tributos_nf_faturamento',
        'descricao' => 'Guia DAS Outubro (NFs)',
        'valor' => 190.00,
        'data_competencia' => $dataRef,
        'data_vencimento' => '2026-11-20',
        'status' => 'pendente',
        'ja_contabilizado_dre_presente' => '1',
    ])->assertSessionHas('sucesso');

    expect($das->fresh()->ja_contabilizado_dre)->toBeFalse();

    $respDreApos = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => $mes]));
    $respDreApos->assertOk();
    $respDreApos->assertSee('Abatendo R$ 500,00 gerais'); // 310 + 190
    $respDreApos->assertSee('R$ 810,00'); // 1310 - 500
});
