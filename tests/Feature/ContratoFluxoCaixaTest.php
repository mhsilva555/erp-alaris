<?php

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\ContratoItem;
use App\Models\MovimentacaoFinanceira;
use App\Models\Tecnico;
use App\Models\User;
use App\Models\Visita;

test('contrato ativo sincroniza receita de mensalidade no fluxo de caixa para o mes de vigencia', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Supermercado Central',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $contrato = Contrato::create([
        'numero' => 'CTR-2026-0099',
        'cliente_id' => $cliente->id,
        'titulo' => 'Contrato Mensal de Pragas',
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_INDETERMINADO,
        'data_inicio' => '2026-11-01',
        'periodicidade' => Contrato::PERIODICIDADE_QUINZENAL,
        'dia_preferencial' => 7,
        'dia_semana' => 1,
        'tipo_servico' => 'controle_pragas',
        'valor_total' => 450.00,
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
    ]);

    ContratoItem::create([
        'contrato_id' => $contrato->id,
        'tipo_servico' => 'controle_pragas',
        'descricao' => 'Controle Integrado de Pragas',
        'quantidade' => 1,
        'valor_unitario' => 450.00,
        'valor_total' => 450.00,
    ]);

    // Visita a página de fluxo de caixa para novembro/2026
    $response = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-11']));
    $response->assertOk();

    // Verifica que a movimentação de receita foi gerada automaticamente
    $mov = MovimentacaoFinanceira::where('contrato_id', $contrato->id)
        ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
        ->first();

    expect($mov)->not->toBeNull();
    expect((float) $mov->valor)->toBe(450.00);
    expect($mov->categoria)->toBe('mensalidade_contrato');
    expect($mov->status)->toBe(MovimentacaoFinanceira::STATUS_PENDENTE);
    expect($mov->data_competencia->toDateString())->toBe('2026-11-01');
    expect($mov->data_vencimento->toDateString())->toBe('2026-11-07');
    expect($mov->cliente_id)->toBe($cliente->id);

    // Verifica se na view é exibido o link com o Contrato e o cliente
    $response->assertSee('Contrato #CTR-2026-0099');
    $response->assertSee('Supermercado Central');
    $response->assertSee('450,00');
});

test('ordem de servico com preco fechado de contrato deduz despesas sem duplicar faturamento', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Restaurante Sabor Nobre',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $tecnico = Tecnico::create([
        'nome' => 'José Silveira',
        'valor_diaria_padrao' => 60.00,
        'ativo' => true,
    ]);

    $contrato = Contrato::create([
        'numero' => 'CTR-2026-0100',
        'cliente_id' => $cliente->id,
        'titulo' => 'Contrato Mensal de Higienização',
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_INDETERMINADO,
        'data_inicio' => '2026-11-01',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'dia_preferencial' => 10,
        'tipo_servico' => 'limpeza',
        'valor_total' => 500.00,
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
    ]);

    // Visita vinculada a contrato de preço fechado possui valor_cobrado = 0.00
    $visita = Visita::create([
        'contrato_id' => $contrato->id,
        'cliente_id' => $cliente->id,
        'tecnico_id' => $tecnico->id,
        'data_hora' => '2026-11-05 09:00:00',
        'status' => Visita::STATUS_CONCLUIDA,
        'tipo_visita' => Visita::TIPO_VISITA_EXECUCAO,
        'tipo_servico' => Visita::TIPO_SERVICO_LIMPEZA,
        'valor_cobrado' => 0.00,
        'custo_mao_de_obra' => 60.00,
    ]);

    // Sincroniza movimentações da visita (gera a diária a pagar do técnico)
    $this->actingAs($admin)->put(route('visitas.update', $visita), [
        'cliente_id' => $cliente->id,
        'tecnico_id' => $tecnico->id,
        'contrato_id' => $contrato->id,
        'data_hora' => '2026-11-05 09:00',
        'status' => Visita::STATUS_CONCLUIDA,
        'tipo_visita' => Visita::TIPO_VISITA_EXECUCAO,
        'tipo_servico' => Visita::TIPO_SERVICO_LIMPEZA,
        'valor_cobrado' => 0.00,
        'custo_mao_de_obra' => 60.00,
    ]);

    // Acessa o fluxo de caixa
    $response = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-11']));
    $response->assertOk();

    // Verifica que existe a despesa de diária de R$ 60 e a receita de contrato de R$ 500
    $movDespesa = MovimentacaoFinanceira::where('visita_id', $visita->id)->where('tipo', MovimentacaoFinanceira::TIPO_DESPESA)->first();
    $movReceitaContrato = MovimentacaoFinanceira::where('contrato_id', $contrato->id)->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)->first();

    expect($movDespesa)->not->toBeNull();
    expect((float) $movDespesa->valor)->toBe(60.00);

    expect($movReceitaContrato)->not->toBeNull();
    expect((float) $movReceitaContrato->valor)->toBe(500.00);

    // O faturamento consolidado DRE no fluxo deve ser 500.00 (não 0.00)
    $response->assertSee('500,00');
    // Saldo projetado: 500.00 - 60.00 = +440.00
    $response->assertSee('440,00');
});

test('liquidacao da receita de contrato recalcula o saldo realizado do caixa', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Padaria Estrela',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $contrato = Contrato::create([
        'numero' => 'CTR-2026-0101',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_INDETERMINADO,
        'data_inicio' => '2026-11-01',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'valor_total' => 600.00,
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
    ]);

    $contrato->sincronizarMovimentacaoMes('2026-11');

    $mov = MovimentacaoFinanceira::where('contrato_id', $contrato->id)->first();
    expect($mov->status)->toBe(MovimentacaoFinanceira::STATUS_PENDENTE);

    // Liquida a movimentação
    $response = $this->actingAs($admin)->patch(route('financeiro.status', $mov), [
        'status' => MovimentacaoFinanceira::STATUS_PAGO,
    ]);
    $response->assertRedirect();

    $mov->refresh();
    expect($mov->status)->toBe(MovimentacaoFinanceira::STATUS_PAGO);
    expect($mov->data_pagamento)->not->toBeNull();

    // Consulta fluxo de caixa: receitas realizadas agora incluem 600,00
    $responseFluxo = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-11']));
    $responseFluxo->assertSee('600,00');
});

test('suspensao ou cancelamento do contrato remove receitas pendentes futuras sem expurgar pagas', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Hotel Plaza',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $contrato = Contrato::create([
        'numero' => 'CTR-2026-0102',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_INDETERMINADO,
        'data_inicio' => now()->startOfMonth()->toDateString(),
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'valor_total' => 800.00,
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
    ]);

    // Cria movimentação paga do mês anterior
    $mesAnterior = now()->subMonth()->format('Y-m');
    $movPaga = MovimentacaoFinanceira::create([
        'contrato_id' => $contrato->id,
        'cliente_id' => $cliente->id,
        'tipo' => MovimentacaoFinanceira::TIPO_RECEITA,
        'categoria' => 'mensalidade_contrato',
        'descricao' => 'Mensalidade Contrato Mês Passado',
        'valor' => 800.00,
        'data_competencia' => now()->subMonth()->startOfMonth()->toDateString(),
        'data_vencimento' => now()->subMonth()->startOfMonth()->day(10)->toDateString(),
        'data_pagamento' => now()->subMonth()->startOfMonth()->day(10)->toDateString(),
        'status' => MovimentacaoFinanceira::STATUS_PAGO,
    ]);

    // Cria movimentação pendente do mês atual
    $contrato->sincronizarMovimentacaoMes(now());
    $movPendente = MovimentacaoFinanceira::where('contrato_id', $contrato->id)
        ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
        ->first();
    expect($movPendente)->not->toBeNull();

    // Cancela o contrato
    $this->actingAs($admin)->post(route('contratos.cancelar', $contrato));

    // A movimentação paga permanece intacta
    expect(MovimentacaoFinanceira::find($movPaga->id))->not->toBeNull();

    // A movimentação pendente foi removida
    expect(MovimentacaoFinanceira::find($movPendente->id))->toBeNull();
});

test('contrato de atendimento unico pontual lanca receita sem titulo de mensalidade e nao duplica na finalizacao da os', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Empresa do Flávio',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $tecnico = Tecnico::create([
        'nome' => 'Técnico Teste',
        'valor_diaria_padrao' => 50.00,
        'ativo' => true,
    ]);

    // Cria contrato pontual (atendimento_unico) com modelo por_visita
    $responseContrato = $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'CTR-2026-0002',
        'cliente_id' => $cliente->id,
        'titulo' => 'Dedetização Pontual',
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_INDETERMINADO,
        'data_inicio' => now()->startOfMonth()->toDateString(),
        'periodicidade' => Contrato::PERIODICIDADE_UNICO,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_POR_VISITA,
        'itens' => [
            [
                'descricao' => 'Aplicação Pontual',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '200,00',
            ],
        ],
    ]);

    $responseContrato->assertSessionHasNoErrors();
    $contrato = Contrato::where('numero', 'CTR-2026-0002')->firstOrFail();

    // Deve ter criado apenas 1 receita no contrato com título pontual (sem "Mensalidade")
    $movContrato = MovimentacaoFinanceira::where('contrato_id', $contrato->id)
        ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
        ->get();

    expect($movContrato)->toHaveCount(1);
    expect((float) $movContrato->first()->valor)->toBe(200.00);
    expect($movContrato->first()->categoria)->toBe('servico_pontual_contrato');
    expect($movContrato->first()->descricao)->toBe('Serviço Pontual Contrato #CTR-2026-0002 — Empresa do Flávio');
    expect($movContrato->first()->descricao)->not->toContain('Mensalidade');

    // Não deve gerar nova receita no mês seguinte
    Contrato::sincronizarContratosAtivosNoMes(now()->addMonth()->format('Y-m'));
    expect(MovimentacaoFinanceira::where('contrato_id', $contrato->id)->count())->toBe(1);

    // Cria a OS vinculada ao contrato pontual e finaliza
    $responseOs = $this->actingAs($admin)->post(route('visitas.store'), [
        'cliente_id' => $cliente->id,
        'contrato_id' => $contrato->id,
        'tecnico_id' => $tecnico->id,
        'data_hora' => now()->format('Y-m-d 10:00:00'),
        'status' => Visita::STATUS_AGENDADA,
        'tipo_visita' => Visita::TIPO_VISITA_EXECUCAO,
        'tipo_servico' => 'controle_pragas',
        'valor_cobrado' => '200,00',
        'custo_mao_de_obra' => '50,00',
    ]);

    $responseOs->assertSessionHasNoErrors();
    $visita = Visita::where('contrato_id', $contrato->id)->firstOrFail();
    expect((float) $visita->valor_cobrado)->toBe(0.0);

    // Finaliza a OS via endpoint dedicado
    $responseFinalizar = $this->actingAs($admin)->post(route('visitas.finalizar', $visita), [
        'observacoes' => 'Serviço pontual concluído.',
    ]);
    $responseFinalizar->assertSessionHasNoErrors();

    // A OS NÃO deve gerar movimentação de receita duplicada
    expect(MovimentacaoFinanceira::where('visita_id', $visita->id)->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)->count())->toBe(0);
    // Apenas a despesa de diária do técnico deve existir para a OS
    $despesaOs = MovimentacaoFinanceira::where('visita_id', $visita->id)->where('tipo', MovimentacaoFinanceira::TIPO_DESPESA)->first();
    expect($despesaOs)->not->toBeNull();
    expect((float) $despesaOs->valor)->toBe(50.00);

    // No Fluxo de Caixa, aparece "Serviço Pontual Contrato" e NÃO "Mensalidade", com saldo previsto +150,00 (200 - 50)
    $fluxo = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => now()->format('Y-m')]));
    $fluxo->assertOk();
    $fluxo->assertSee('Serviço Pontual Contrato #CTR-2026-0002');
    $fluxo->assertDontSee('Mensalidade Contrato #CTR-2026-0002');
    $fluxo->assertSee('150,00');

    // No DRE, o faturamento total é 200,00 (sem duplicidade) e o badge da OS não exibe "Mensalidade"
    $dre = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => now()->format('Y-m')]));
    $dre->assertOk();
    $dre->assertSee('Pontual CTR');
});

test('contrato pagamento unico com vigencia entre meses e periodicidade semanal lanca apenas uma vez no mes inicial', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Condomínio Horizonte',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $tecnico = Tecnico::create([
        'nome' => 'Carlos Técnico',
        'valor_diaria_padrao' => 50.00,
        'ativo' => true,
    ]);

    $response = $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'CTR-2026-UNICO-01',
        'cliente_id' => $cliente->id,
        'titulo' => 'Tratamento Semanal Período Fechado',
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-01-10',
        'periodicidade' => Contrato::PERIODICIDADE_SEMANAL,
        'dia_semana' => 4,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PAGAMENTO_UNICO,
        'itens' => [
            [
                'descricao' => 'Pacote Semanal 30 Dias',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '900,00',
            ],
        ],
    ]);

    $response->assertSessionHasNoErrors();
    $contrato = Contrato::where('numero', 'CTR-2026-UNICO-01')->firstOrFail();

    // Acessa Fluxo de Caixa em Dezembro/2026 e Janeiro/2027
    $fluxoDez = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-12']));
    $fluxoDez->assertOk();
    $fluxoDez->assertSee('Pagamento Único Contrato #CTR-2026-UNICO-01');
    $fluxoDez->assertSee('900,00');

    $fluxoJan = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2027-01']));
    $fluxoJan->assertOk();
    $fluxoJan->assertDontSee('Pagamento Único Contrato #CTR-2026-UNICO-01');
    $fluxoJan->assertDontSee('900,00');

    // Deve existir apenas 1 lançamento no banco (competência 2026-12-01)
    $movs = MovimentacaoFinanceira::where('contrato_id', $contrato->id)
        ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
        ->get();

    expect($movs)->toHaveCount(1);
    expect($movs->first()->categoria)->toBe('pagamento_unico_contrato');
    expect($movs->first()->data_competencia->toDateString())->toBe('2026-12-01');
    expect((float) $movs->first()->valor)->toBe(900.00);

    // No DRE: aparece em Dezembro/2026 e NÃO aparece duplicado em Janeiro/2027
    $dreDez = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => '2026-12']));
    $dreDez->assertOk();
    $dreDez->assertSee('CTR-2026-UNICO-01');
    $dreDez->assertSee('900,00');

    $dreJan = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => '2027-01']));
    $dreJan->assertOk();
    $dreJan->assertDontSee('CTR-2026-UNICO-01');

    // OS vinculada ao contrato Pagamento Único não cobra valor avulso na OS
    $this->actingAs($admin)->post(route('visitas.store'), [
        'cliente_id' => $cliente->id,
        'contrato_id' => $contrato->id,
        'tecnico_id' => $tecnico->id,
        'data_hora' => '2026-12-17 09:00:00',
        'status' => Visita::STATUS_CONCLUIDA,
        'tipo_visita' => Visita::TIPO_VISITA_EXECUCAO,
        'tipo_servico' => 'controle_pragas',
        'valor_cobrado' => '900,00',
        'custo_mao_de_obra' => '50,00',
    ])->assertSessionHasNoErrors();

    $visita = Visita::where('contrato_id', $contrato->id)->firstOrFail();
    expect((float) $visita->valor_cobrado)->toBe(0.0);
    expect(MovimentacaoFinanceira::where('visita_id', $visita->id)->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)->count())->toBe(0);
});

test('contrato mensal determinado de 10-12 a 10-01 nao duplica mensalidade na virada do mes e limpa pendencia duplicada', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Clínica Vida',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $contrato = Contrato::create([
        'numero' => 'CTR-2026-MENSAL-DET',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-01-10',
        'periodicidade' => Contrato::PERIODICIDADE_SEMANAL,
        'dia_preferencial' => 10,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
        'valor_total' => 750.00,
    ]);

    // Simula uma pendência duplicada pré-existente em janeiro/2027
    MovimentacaoFinanceira::create([
        'contrato_id' => $contrato->id,
        'cliente_id' => $cliente->id,
        'tipo' => MovimentacaoFinanceira::TIPO_RECEITA,
        'categoria' => 'mensalidade_contrato',
        'descricao' => 'Mensalidade Contrato #CTR-2026-MENSAL-DET — Clínica Vida',
        'valor' => 750.00,
        'data_competencia' => '2027-01-01',
        'data_vencimento' => '2027-01-10',
        'status' => MovimentacaoFinanceira::STATUS_PENDENTE,
    ]);

    $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-12']))->assertOk();
    $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2027-01']))->assertOk();

    $movs = MovimentacaoFinanceira::where('contrato_id', $contrato->id)
        ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
        ->get();

    // Deve restar apenas a parcela do mês inicial (Dezembro/2026)
    expect($movs)->toHaveCount(1);
    expect($movs->first()->data_competencia->toDateString())->toBe('2026-12-01');
});

test('contrato mensal determinado de 2 meses gera exatamente 2 parcelas e por visita nao gera receita automatica no contrato', function () {
    $cliente = Cliente::create([
        'nome' => 'Empresa Ciclo Dois Meses',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $contrato2Meses = Contrato::create([
        'numero' => 'CTR-2026-2M',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-02-10',
        'periodicidade' => Contrato::PERIODICIDADE_SEMANAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
        'valor_total' => 500.00,
    ]);

    $contrato2Meses->sincronizarMovimentacaoMes('2026-12');
    $contrato2Meses->sincronizarMovimentacaoMes('2027-01');
    $contrato2Meses->sincronizarMovimentacaoMes('2027-02');

    $datas = MovimentacaoFinanceira::where('contrato_id', $contrato2Meses->id)
        ->orderBy('data_competencia')
        ->pluck('data_competencia')
        ->map->toDateString()
        ->all();

    expect($datas)->toBe(['2026-12-01', '2027-01-01']);

    $contratoPorVisita = Contrato::create([
        'numero' => 'CTR-2026-VISITA',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-01-10',
        'periodicidade' => Contrato::PERIODICIDADE_SEMANAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_POR_VISITA,
        'valor_total' => 300.00,
    ]);

    $contratoPorVisita->sincronizarMovimentacaoMes('2026-12');
    $contratoPorVisita->sincronizarMovimentacaoMes('2027-01');

    expect(MovimentacaoFinanceira::where('contrato_id', $contratoPorVisita->id)->count())->toBe(0);

    $contratoAnual = Contrato::create([
        'numero' => 'CTR-2026-ANUAL',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-12-10',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_FIXO_ANUAL,
        'valor_total' => 2400.00,
    ]);

    $contratoAnual->sincronizarMovimentacaoMes('2026-12');
    $contratoAnual->sincronizarMovimentacaoMes('2027-01');
    $contratoAnual->sincronizarMovimentacaoMes('2027-12');

    $datasAnual = MovimentacaoFinanceira::where('contrato_id', $contratoAnual->id)
        ->orderBy('data_competencia')
        ->pluck('data_competencia')
        ->map->toDateString()
        ->all();

    expect($datasAnual)->toBe(['2026-12-01']);
});

test('contrato parcelado flexivel permite multiplas parcelas no mesmo mes e alinha fluxo de caixa, dre e pdf', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Indústria Delta',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $tecnico = Tecnico::create([
        'nome' => 'Marcos Técnico',
        'valor_diaria_padrao' => 50.00,
        'ativo' => true,
    ]);

    // Contrato de 90 dias (10/12/2026 a 10/03/2027), total R$ 1.800,00:
    // 2 parcelas em Dezembro/2026 (R$ 800,00 + R$ 500,00) e 1 parcela em Janeiro/2027 (R$ 500,00)
    $response = $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'CTR-2026-PARC-01',
        'cliente_id' => $cliente->id,
        'titulo' => 'Contrato 90 Dias Parcelamento Flexível',
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-03-10',
        'periodicidade' => Contrato::PERIODICIDADE_SEMANAL,
        'dia_semana' => 4,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PARCELADO,
        'itens' => [
            [
                'descricao' => 'Controle Trimestral Completo',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '1.800,00',
            ],
        ],
        'parcelas' => [
            [
                'data_vencimento' => '2026-12-10',
                'valor' => '800,00',
                'descricao' => 'Entrada',
            ],
            [
                'data_vencimento' => '2026-12-25',
                'valor' => '500,00',
                'descricao' => 'Reforço Dezembro',
            ],
            [
                'data_vencimento' => '2027-01-25',
                'valor' => '500,00',
                'descricao' => 'Parcela Final',
            ],
        ],
    ]);

    $response->assertSessionHasNoErrors();
    $contrato = Contrato::where('numero', 'CTR-2026-PARC-01')->firstOrFail();

    expect($contrato->parcelas)->toHaveCount(3);

    $movs = MovimentacaoFinanceira::where('contrato_id', $contrato->id)
        ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
        ->orderBy('data_vencimento')
        ->get();

    expect($movs)->toHaveCount(3);
    expect($movs->pluck('valor')->map(fn ($v) => (float) $v)->all())->toBe([800.0, 500.0, 500.0]);
    expect($movs->pluck('data_vencimento')->map->toDateString()->all())->toBe(['2026-12-10', '2026-12-25', '2027-01-25']);

    // Fluxo de Caixa Dezembro/2026 exibe as 2 parcelas (total R$ 1.300,00)
    $fluxoDez = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-12']));
    $fluxoDez->assertOk();
    $fluxoDez->assertSee('Parcela 1/3 Contrato #CTR-2026-PARC-01');
    $fluxoDez->assertSee('Parcela 2/3 Contrato #CTR-2026-PARC-01');
    $fluxoDez->assertSee('1.300,00');

    // Fluxo de Caixa Janeiro/2027 exibe a 3ª parcela (R$ 500,00)
    $fluxoJan = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2027-01']));
    $fluxoJan->assertOk();
    $fluxoJan->assertSee('Parcela 3/3 Contrato #CTR-2026-PARC-01');
    $fluxoJan->assertSee('500,00');

    // Fluxo de Caixa Fevereiro/2027 não exibe parcelas do contrato
    $fluxoFev = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2027-02']));
    $fluxoFev->assertOk();
    $fluxoFev->assertDontSee('parcela_contrato');
    $fluxoFev->assertDontSee('Parcela 1/3 Contrato #CTR-2026-PARC-01');

    // DRE Dezembro/2026 apura R$ 1.300,00 (soma das 2 parcelas do mês) e Janeiro/2027 apura R$ 500,00
    $dreDez = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => '2026-12']));
    $dreDez->assertOk();
    $dreDez->assertSee('1.300,00');

    $dreJan = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => '2027-01']));
    $dreJan->assertOk();
    $dreJan->assertSee('500,00');

    $dreFev = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => '2027-02']));
    $dreFev->assertOk();
    $dreFev->assertDontSee('CTR-2026-PARC-01');

    // OS vinculada ao contrato parcelado não gera receita duplicada
    $this->actingAs($admin)->post(route('visitas.store'), [
        'cliente_id' => $cliente->id,
        'contrato_id' => $contrato->id,
        'tecnico_id' => $tecnico->id,
        'data_hora' => '2026-12-17 09:00:00',
        'status' => Visita::STATUS_CONCLUIDA,
        'tipo_visita' => Visita::TIPO_VISITA_EXECUCAO,
        'tipo_servico' => 'controle_pragas',
        'valor_cobrado' => '1800,00',
        'custo_mao_de_obra' => '50,00',
    ])->assertSessionHasNoErrors();

    $visita = Visita::where('contrato_id', $contrato->id)->firstOrFail();
    expect((float) $visita->valor_cobrado)->toBe(0.0);

    // PDF exibe cronograma de pagamento
    $pdfHtml = $this->actingAs($admin)->get(route('contratos.pdf', $contrato));
    $pdfHtml->assertOk();
    $pdfHtml->assertSee('Cronograma de Pagamento (3x)');
    $pdfHtml->assertSee('10/12/2026');
    $pdfHtml->assertSee('25/12/2026');
    $pdfHtml->assertSee('25/01/2027');
});

test('contrato parcelado valida soma das parcelas, protege parcelas pagas e ativa proposta com parcelas', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Comércio Paulista',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    // 1. Rejeita criação quando soma das parcelas não bate com o valor total
    $invalidResp = $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'CTR-PARC-ERR',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2027-02-28',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PARCELADO,
        'itens' => [
            [
                'descricao' => 'Serviço 90 dias',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '1.000,00',
            ],
        ],
        'parcelas' => [
            ['data_vencimento' => '2026-12-10', 'valor' => '400,00'],
            ['data_vencimento' => '2027-01-10', 'valor' => '400,00'],
        ],
    ]);

    $invalidResp->assertSessionHasErrors('parcelas');

    // 2. Proposta parcelada não gera movimentações até ser ativada
    $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'PROP-PARC-01',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_PROPOSTA,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2027-02-28',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PARCELADO,
        'itens' => [
            [
                'descricao' => 'Serviço 90 dias',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '900,00',
            ],
        ],
        'parcelas' => [
            ['data_vencimento' => '2026-12-05', 'valor' => '300,00'],
            ['data_vencimento' => '2026-12-20', 'valor' => '300,00'],
            ['data_vencimento' => '2027-01-15', 'valor' => '300,00'],
        ],
    ])->assertSessionHasNoErrors();

    $proposta = Contrato::where('numero', 'PROP-PARC-01')->firstOrFail();
    expect($proposta->parcelas)->toHaveCount(3);
    expect(MovimentacaoFinanceira::where('contrato_id', $proposta->id)->count())->toBe(0);

    // Ao aprovar/ativar, gera as 3 movimentações no caixa
    $this->actingAs($admin)->post(route('contratos.ativar', $proposta))->assertSessionHasNoErrors();
    expect(MovimentacaoFinanceira::where('contrato_id', $proposta->id)->count())->toBe(3);

    // 3. Liquida a 1ª parcela e verifica bloqueio na tentativa de alterar/excluir a parcela paga
    $proposta->load('parcelas.movimentacao');
    $parcela1 = $proposta->parcelas->first();
    $parcela2 = $proposta->parcelas->get(1);
    $parcela3 = $proposta->parcelas->get(2);

    $parcela1->movimentacao->update([
        'status' => MovimentacaoFinanceira::STATUS_PAGO,
        'data_pagamento' => '2026-12-05',
    ]);

    $blockedEdit = $this->actingAs($admin)->put(route('contratos.update', $proposta), [
        'numero' => 'PROP-PARC-01',
        'cliente_id' => $cliente->id,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2027-02-28',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PARCELADO,
        'parcelas_presente' => '1',
        'itens' => [
            [
                'descricao' => 'Serviço 90 dias',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '900,00',
            ],
        ],
        'parcelas' => [
            ['id' => $parcela1->id, 'data_vencimento' => '2026-12-05', 'valor' => '200,00'],
            ['id' => $parcela2->id, 'data_vencimento' => '2026-12-20', 'valor' => '350,00'],
            ['id' => $parcela3->id, 'data_vencimento' => '2027-01-15', 'valor' => '350,00'],
        ],
    ]);

    $blockedEdit->assertSessionHasErrors('parcelas');

    // Mas permite alterar as parcelas pendentes mantendo a parcela paga intacta
    $validEdit = $this->actingAs($admin)->put(route('contratos.update', $proposta), [
        'numero' => 'PROP-PARC-01',
        'cliente_id' => $cliente->id,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2027-02-28',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PARCELADO,
        'parcelas_presente' => '1',
        'itens' => [
            [
                'descricao' => 'Serviço 90 dias',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '900,00',
            ],
        ],
        'parcelas' => [
            ['id' => $parcela1->id, 'data_vencimento' => '2026-12-05', 'valor' => '300,00'],
            ['id' => $parcela2->id, 'data_vencimento' => '2026-12-22', 'valor' => '250,00'],
            ['id' => $parcela3->id, 'data_vencimento' => '2027-02-10', 'valor' => '350,00'],
        ],
    ]);

    $validEdit->assertSessionHasNoErrors();
    $parcela2->refresh();
    $parcela3->refresh();
    expect((float) $parcela2->valor)->toBe(250.0);
    expect($parcela2->data_vencimento->toDateString())->toBe('2026-12-22');
    expect((float) $parcela3->valor)->toBe(350.0);
    expect($parcela3->data_vencimento->toDateString())->toBe('2027-02-10');
});

test('bloqueia conversao de contrato com receita paga para parcelado e preserva lancamentos manuais avulsos', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Empresa Blindagem',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $contrato = Contrato::create([
        'numero' => 'CTR-BLIND-01',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2027-02-28',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PAGAMENTO_UNICO,
        'valor_total' => 900.00,
    ]);

    $movPaga = $contrato->sincronizarMovimentacaoMes('2026-12');
    $movPaga->update([
        'status' => MovimentacaoFinanceira::STATUS_PAGO,
        'data_pagamento' => '2026-12-02',
    ]);

    // Tenta converter para parcelado após receita já estar liquidada -> bloqueado
    $resp = $this->actingAs($admin)->put(route('contratos.update', $contrato), [
        'numero' => 'CTR-BLIND-01',
        'cliente_id' => $cliente->id,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2027-02-28',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PARCELADO,
        'parcelas_presente' => '1',
        'itens' => [
            [
                'descricao' => 'Serviço',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '900,00',
            ],
        ],
        'parcelas' => [
            ['data_vencimento' => '2026-12-10', 'valor' => '450,00'],
            ['data_vencimento' => '2027-01-10', 'valor' => '450,00'],
        ],
    ]);

    $resp->assertSessionHasErrors('modelo_cobranca');

    // Lançamento manual avulso vinculado ao contrato não é removido na reconciliação
    $movManual = MovimentacaoFinanceira::create([
        'contrato_id' => $contrato->id,
        'cliente_id' => $cliente->id,
        'tipo' => MovimentacaoFinanceira::TIPO_RECEITA,
        'categoria' => 'taxa_extra_manual',
        'descricao' => 'Taxa adicional combinada',
        'valor' => 75.00,
        'data_competencia' => '2026-12-15',
        'data_vencimento' => '2026-12-15',
        'status' => MovimentacaoFinanceira::STATUS_PENDENTE,
    ]);

    $contrato->reconciliarMovimentacoesFinanceiras();
    expect(MovimentacaoFinanceira::find($movManual->id))->not->toBeNull();
});

test('fluxo de caixa permite filtrar lancamentos por cliente, contrato, tipo, status, busca e todo o historico', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $clienteA = Cliente::create(['nome' => 'Alpha Alimentos', 'cidade' => 'Imperatriz', 'estado' => 'MA']);
    $clienteB = Cliente::create(['nome' => 'Beta Logística', 'cidade' => 'Imperatriz', 'estado' => 'MA']);
    $tecnico = Tecnico::create(['nome' => 'João Técnico', 'valor_diaria_padrao' => 50.00, 'ativo' => true]);

    $contratoA = Contrato::create([
        'numero' => 'CTR-FILTRO-A',
        'cliente_id' => $clienteA->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2027-02-28',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PARCELADO,
        'valor_total' => 700.00,
    ]);

    $parcelaDez = $contratoA->parcelas()->create([
        'numero_parcela' => 1,
        'descricao' => 'Parcela Dezembro',
        'valor' => 300.00,
        'data_vencimento' => '2026-12-10',
    ]);
    $parcelaJan = $contratoA->parcelas()->create([
        'numero_parcela' => 2,
        'descricao' => 'Parcela Janeiro',
        'valor' => 400.00,
        'data_vencimento' => '2027-01-10',
    ]);
    $contratoA->reconciliarMovimentacoesFinanceiras();

    $contratoB = Contrato::create([
        'numero' => 'CTR-FILTRO-B',
        'cliente_id' => $clienteB->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2026-12-31',
        'periodicidade' => Contrato::PERIODICIDADE_UNICO,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PAGAMENTO_UNICO,
        'valor_total' => 950.00,
    ]);
    $contratoB->reconciliarMovimentacoesFinanceiras();

    // OS vinculada ao contratoA gerando despesa de diária
    $visitaA = Visita::create([
        'cliente_id' => $clienteA->id,
        'contrato_id' => $contratoA->id,
        'tecnico_id' => $tecnico->id,
        'data_hora' => '2026-12-12 09:00:00',
        'status' => Visita::STATUS_CONCLUIDA,
        'tipo_visita' => Visita::TIPO_VISITA_EXECUCAO,
        'tipo_servico' => 'controle_pragas',
        'valor_cobrado' => 0.00,
        'custo_mao_de_obra' => 50.00,
    ]);
    MovimentacaoFinanceira::create([
        'visita_id' => $visitaA->id,
        'tipo' => MovimentacaoFinanceira::TIPO_DESPESA,
        'categoria' => 'mao_de_obra',
        'descricao' => "Diária Técnico OS #{$visitaA->id} - João Técnico",
        'valor' => 50.00,
        'data_competencia' => '2026-12-12',
        'status' => MovimentacaoFinanceira::STATUS_PAGO,
        'data_pagamento' => '2026-12-12',
    ]);

    // 1. Filtra por cliente A em Dezembro/2026 -> mostra parcela do contrato A e diária da OS do cliente A, e NÃO mostra contrato B
    $respCliente = $this->actingAs($admin)->get(route('financeiro.fluxo', [
        'mes' => '2026-12',
        'cliente_id' => $clienteA->id,
    ]));
    $respCliente->assertOk();
    $respCliente->assertSee('Parcela 1/2 Contrato #CTR-FILTRO-A');
    $respCliente->assertSee("Diária Técnico OS #{$visitaA->id}");
    $respCliente->assertDontSee('Pagamento Único Contrato #CTR-FILTRO-B');
    $respCliente->assertSee('250,00'); // Saldo do filtro: 300 - 50

    // 2. Filtra por contrato A com todos_meses=1 -> lista parcelas de Dezembro e Janeiro juntas
    $respContratoHistorico = $this->actingAs($admin)->get(route('financeiro.fluxo', [
        'mes' => '2026-12',
        'contrato_id' => $contratoA->id,
        'todos_meses' => '1',
        'tipo' => 'receita',
    ]));
    $respContratoHistorico->assertOk();
    $respContratoHistorico->assertSee('Parcela 1/2 Contrato #CTR-FILTRO-A');
    $respContratoHistorico->assertSee('Parcela 2/2 Contrato #CTR-FILTRO-A');
    $respContratoHistorico->assertSee('700,00'); // Soma das 2 receitas do contrato
    $respContratoHistorico->assertDontSee("Diária Técnico OS #{$visitaA->id}");

    // 3. Filtra por status=pago e busca textual
    $respPago = $this->actingAs($admin)->get(route('financeiro.fluxo', [
        'mes' => '2026-12',
        'status' => 'pago',
        'busca' => 'João Técnico',
    ]));
    $respPago->assertOk();
    $respPago->assertSee("Diária Técnico OS #{$visitaA->id}");
    $respPago->assertDontSee('Parcela 1/2 Contrato #CTR-FILTRO-A');
});

test('novo contrato em dezembro com recebimento no termino em janeiro lanca apenas em janeiro e alinha dre', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Indústria Delta',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $response = $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'CTR-REC-TERM-01',
        'cliente_id' => $cliente->id,
        'titulo' => 'Serviço Dezembro com Recebimento em Janeiro',
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-01-18',
        'periodicidade' => Contrato::PERIODICIDADE_SEMANAL,
        'dia_semana' => 4,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_FECHAMENTO_PERIODO,
        'regra_recebimento' => Contrato::REGRA_RECEBIMENTO_TERMINO,
        'itens' => [
            [
                'descricao' => 'Controle Completo Dez-Jan',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '1200,00',
            ],
        ],
    ]);

    $response->assertSessionHasNoErrors();
    $contrato = Contrato::where('numero', 'CTR-REC-TERM-01')->firstOrFail();

    // Fluxo de Caixa Dezembro/2026 não deve exibir a receita
    $fluxoDez = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-12']));
    $fluxoDez->assertOk();
    $fluxoDez->assertDontSee('Fechamento Contrato #CTR-REC-TERM-01');
    $fluxoDez->assertDontSee('1.200,00');

    // Fluxo de Caixa Janeiro/2027 deve exibir a receita com vencimento 18/01/2027
    $fluxoJan = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2027-01']));
    $fluxoJan->assertOk();
    $fluxoJan->assertSee('Fechamento Contrato #CTR-REC-TERM-01');
    $fluxoJan->assertSee('18/01/2027');
    $fluxoJan->assertSee('1.200,00');

    // DRE Dezembro/2026 = 0 e Janeiro/2027 = 1.200,00
    $dreDez = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => '2026-12']));
    $dreDez->assertOk();
    $dreDez->assertDontSee('CTR-REC-TERM-01');

    $dreJan = $this->actingAs($admin)->get(route('financeiro.relatorio', ['mes' => '2027-01']));
    $dreJan->assertOk();
    $dreJan->assertSee('CTR-REC-TERM-01');
    $dreJan->assertSee('1.200,00');

    $movs = MovimentacaoFinanceira::where('contrato_id', $contrato->id)->get();
    expect($movs)->toHaveCount(1);
    expect($movs->first()->data_competencia->toDateString())->toBe('2027-01-18');
    expect($movs->first()->data_vencimento->toDateString())->toBe('2027-01-18');
});

test('contrato com termino em dezembro e prazo em dias apos termino fatura corretamente em janeiro', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Comércio Ômega',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $response = $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'CTR-PRAZO-DIAS-01',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-01',
        'data_fim' => '2026-12-20',
        'periodicidade' => Contrato::PERIODICIDADE_UNICO,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PAGAMENTO_UNICO,
        'regra_recebimento' => Contrato::REGRA_RECEBIMENTO_DIAS_TERMINO,
        'prazo_recebimento_dias' => 25,
        'itens' => [
            [
                'descricao' => 'Dedetização 25ddl',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '650,00',
            ],
        ],
    ]);

    $response->assertSessionHasNoErrors();
    $contrato = Contrato::where('numero', 'CTR-PRAZO-DIAS-01')->firstOrFail();

    // 20/12 + 25 dias = 14/01/2027 -> deve aparecer apenas em Janeiro/2027
    $fluxoDez = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-12']));
    $fluxoDez->assertOk();
    $fluxoDez->assertDontSee('Pagamento Único Contrato #CTR-PRAZO-DIAS-01');
    $fluxoDez->assertDontSee('650,00');

    $fluxoJan = $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2027-01']));
    $fluxoJan->assertOk();
    $fluxoJan->assertSee('Pagamento Único Contrato #CTR-PRAZO-DIAS-01');
    $fluxoJan->assertSee('14/01/2027');
    $fluxoJan->assertSee('650,00');

    $mov = MovimentacaoFinanceira::where('contrato_id', $contrato->id)->firstOrFail();
    expect($mov->data_vencimento->toDateString())->toBe('2027-01-14');
});

test('editar contrato criado em dezembro para receber em janeiro reaproveita o mesmo lancamento sem recriar contrato', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Clínica Aurora',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    // 1. Contrato inicialmente criado em Dezembro com regra padrão (início)
    $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'CTR-REUSO-01',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-05',
        'data_fim' => '2027-01-22',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'dia_preferencial' => 5,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PAGAMENTO_UNICO,
        'itens' => [
            [
                'descricao' => 'Serviço Integrado',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '880,00',
            ],
        ],
    ])->assertSessionHasNoErrors();

    $contrato = Contrato::where('numero', 'CTR-REUSO-01')->firstOrFail();
    $movOriginal = MovimentacaoFinanceira::where('contrato_id', $contrato->id)->firstOrFail();
    $movOriginalId = $movOriginal->id;
    expect($movOriginal->data_competencia->toDateString())->toBe('2026-12-01');

    // 2. Edita o mesmo contrato para receber somente no término (Janeiro/2027)
    $this->actingAs($admin)->put(route('contratos.update', $contrato), [
        'numero' => 'CTR-REUSO-01',
        'cliente_id' => $cliente->id,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-05',
        'data_fim' => '2027-01-22',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'dia_preferencial' => 5,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PAGAMENTO_UNICO,
        'regra_recebimento' => Contrato::REGRA_RECEBIMENTO_TERMINO,
        'itens' => [
            [
                'descricao' => 'Serviço Integrado',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '880,00',
            ],
        ],
    ])->assertSessionHasNoErrors();

    // Deve continuar existindo exatamente 1 registro e com o MESMO ID reaproveitado
    $movsDepois = MovimentacaoFinanceira::where('contrato_id', $contrato->id)->get();
    expect($movsDepois)->toHaveCount(1);
    expect($movsDepois->first()->id)->toBe($movOriginalId);
    expect($movsDepois->first()->data_competencia->toDateString())->toBe('2027-01-22');
    expect($movsDepois->first()->data_vencimento->toDateString())->toBe('2027-01-22');

    // Acessar Dezembro depois não recria nada em Dezembro
    $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-12']))
        ->assertOk()
        ->assertDontSee('Pagamento Único Contrato #CTR-REUSO-01')
        ->assertDontSee('880,00');

    $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2027-01']))
        ->assertOk()
        ->assertSee('Pagamento Único Contrato #CTR-REUSO-01')
        ->assertSee('22/01/2027');
});

test('lancamento ja liquidado em dezembro pode ser reaberto e reaproveitado em janeiro pelo fluxo de caixa ou edicao do contrato', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Hotel Panorama',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $contrato = Contrato::create([
        'numero' => 'CTR-PAGO-JAN',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-01-10',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'dia_preferencial' => 10,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
        'valor_total' => 1100.00,
    ]);

    $mov = $contrato->sincronizarMovimentacaoMes('2026-12');
    $movId = $mov->id;

    // Marca como pago em Dezembro
    $this->actingAs($admin)->patch(route('financeiro.status', $mov), [
        'status' => MovimentacaoFinanceira::STATUS_PAGO,
    ])->assertSessionHasNoErrors();
    expect($mov->fresh()->data_pagamento)->not->toBeNull();

    // 1. Reabrir limpa data_pagamento
    $this->actingAs($admin)->patch(route('financeiro.status', $mov), [
        'status' => MovimentacaoFinanceira::STATUS_PENDENTE,
    ])->assertSessionHasNoErrors();
    expect($mov->fresh()->status)->toBe(MovimentacaoFinanceira::STATUS_PENDENTE);
    expect($mov->fresh()->data_pagamento)->toBeNull();

    // 2. Reagenda diretamente no modal do Fluxo de Caixa para 25/01/2027
    $this->actingAs($admin)->patch(route('financeiro.update', $mov), [
        'descricao' => $mov->descricao,
        'valor' => '1100.00',
        'status' => MovimentacaoFinanceira::STATUS_PENDENTE,
        'data_competencia' => '2027-01-25',
        'data_vencimento' => '2027-01-25',
    ])->assertSessionHasNoErrors();

    $movAtualizada = MovimentacaoFinanceira::findOrFail($movId);
    expect($movAtualizada->data_competencia->toDateString())->toBe('2027-01-25');
    expect($movAtualizada->data_vencimento->toDateString())->toBe('2027-01-25');

    $contrato->refresh();
    expect($contrato->regra_recebimento)->toBe(Contrato::REGRA_RECEBIMENTO_DATA_ESPECIFICA);
    expect($contrato->data_recebimento_prevista->toDateString())->toBe('2027-01-25');

    // Sincronizar Dezembro não recria receita em Dezembro
    $this->actingAs($admin)->get(route('financeiro.fluxo', ['mes' => '2026-12']))
        ->assertOk()
        ->assertDontSee('Mensalidade Contrato #CTR-PAGO-JAN')
        ->assertDontSee('1.100,00');

    // 3. Testa também reabertura direta pela edição do contrato após nova liquidação
    $movAtualizada->update([
        'status' => MovimentacaoFinanceira::STATUS_PAGO,
        'data_pagamento' => '2027-01-25',
    ]);

    $this->actingAs($admin)->put(route('contratos.update', $contrato), [
        'numero' => 'CTR-PAGO-JAN',
        'cliente_id' => $cliente->id,
        'tipo_vigencia' => Contrato::VIGENCIA_DETERMINADO,
        'data_inicio' => '2026-12-10',
        'data_fim' => '2027-01-10',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'dia_preferencial' => 10,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_MENSAL,
        'regra_recebimento' => Contrato::REGRA_RECEBIMENTO_TERMINO,
        'reabrir_lancamento_pago' => '1',
        'itens' => [
            [
                'descricao' => 'Serviço Mensal',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '1100,00',
            ],
        ],
    ])->assertSessionHasNoErrors();

    $movFinal = MovimentacaoFinanceira::where('contrato_id', $contrato->id)->get();
    expect($movFinal)->toHaveCount(1);
    expect($movFinal->first()->id)->toBe($movId);
    expect($movFinal->first()->status)->toBe(MovimentacaoFinanceira::STATUS_PENDENTE);
    expect($movFinal->first()->data_pagamento)->toBeNull();
    expect($movFinal->first()->data_vencimento->toDateString())->toBe('2027-01-10');
});

test('valida exigencia de prazo determinado ao selecionar recebimento no termino do servico', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cliente = Cliente::create([
        'nome' => 'Loja Teste Validação',
        'cidade' => 'Imperatriz',
        'estado' => 'MA',
    ]);

    $resp = $this->actingAs($admin)->post(route('contratos.store'), [
        'numero' => 'CTR-VAL-TERM',
        'cliente_id' => $cliente->id,
        'status' => Contrato::STATUS_ATIVO,
        'tipo_vigencia' => Contrato::VIGENCIA_INDETERMINADO,
        'data_inicio' => '2026-12-01',
        'periodicidade' => Contrato::PERIODICIDADE_MENSAL,
        'tipo_servico' => 'controle_pragas',
        'modelo_cobranca' => Contrato::MODELO_PAGAMENTO_UNICO,
        'regra_recebimento' => Contrato::REGRA_RECEBIMENTO_TERMINO,
        'itens' => [
            [
                'descricao' => 'Serviço',
                'tipo_servico' => 'controle_pragas',
                'quantidade' => 1,
                'valor_unitario' => '500,00',
            ],
        ],
    ]);

    $resp->assertSessionHasErrors('regra_recebimento');
});
