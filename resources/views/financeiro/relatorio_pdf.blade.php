<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>{{ $tituloPeriodo }} — Relatório Gerencial ERP Alaris</title>
    <style>
        @page {
            margin: 12mm 10mm;
            size: a4 landscape;
        }

        * {
            box-sizing: border-box;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        body {
            font-size: 10px;
            color: #1f2937;
            background: #ffffff;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }

        /* Header */
        .header-table {
            width: 100%;
            border-bottom: 2px solid #059669;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #065f46;
            letter-spacing: 0.5px;
        }

        .report-title {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
            margin-top: 2px;
        }

        .report-subtitle {
            font-size: 9px;
            color: #6b7280;
        }

        .meta-info {
            text-align: right;
            font-size: 9px;
            color: #4b5563;
        }

        .meta-info strong {
            color: #111827;
        }

        /* KPI Cards Grid */
        .kpi-table {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: separate;
            border-spacing: 6px;
        }

        .kpi-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
            width: 25%;
        }

        .kpi-card.highlight {
            background: #ecfdf5;
            border-color: #a7f3d0;
        }

        .kpi-title {
            font-size: 8px;
            font-weight: bold;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .kpi-value {
            font-size: 14px;
            font-weight: bold;
            color: #111827;
        }

        .kpi-value.green {
            color: #059669;
        }

        .kpi-value.red {
            color: #dc2626;
        }

        .kpi-value.blue {
            color: #2563eb;
        }

        .kpi-sub {
            font-size: 8px;
            color: #6b7280;
            margin-top: 2px;
        }

        /* Breakdown Summary Table */
        .costs-summary {
            width: 100%;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 9px;
        }

        .costs-summary table {
            width: 100%;
            border-collapse: collapse;
        }

        .costs-summary td {
            padding: 2px 6px;
        }

        /* Data Table */
        .table-title {
            font-size: 10px;
            font-weight: bold;
            color: #374151;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            border-left: 3px solid #059669;
            padding-left: 6px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
            margin-bottom: 15px;
        }

        .data-table th {
            background: #f3f4f6;
            color: #374151;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7.5px;
            letter-spacing: 0.5px;
            padding: 5px 6px;
            border-top: 1px solid #d1d5db;
            border-bottom: 1.5px solid #9ca3af;
            text-align: left;
        }

        .data-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }

        .data-table tr:nth-child(even) td {
            background-color: #fafafa;
        }

        .data-table tfoot td {
            background: #e5e7eb;
            font-weight: bold;
            border-top: 1.5px solid #9ca3af;
            border-bottom: 1.5px solid #9ca3af;
            padding: 6px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .badge {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .badge-neutral { background: #e5e7eb; color: #374151; }
        .badge-comodato { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }

        .footer {
            margin-top: 15px;
            padding-top: 6px;
            border-top: 1px solid #e5e7eb;
            font-size: 8px;
            color: #9ca3af;
            display: flex;
            justify-content: space-between;
        }
    </style>
</head>
<body>

    {{-- Header --}}
    <table class="header-table">
        <tr>
            <td style="vertical-align: middle;">
                <div class="company-name">ALARIS SERVICE</div>
                <div class="report-title">RELATÓRIO GERENCIAL DE LUCRO BRUTO & FORMAÇÃO DE PREÇO</div>
                <div class="report-subtitle">ERP Alaris — Visão: {{ $visao === 'projetado' ? 'DRE Projetado / Orçado (Com Provisão Operacional de Contratos)' : 'DRE Realizado (Competência Efetiva)' }}</div>
            </td>
            <td class="meta-info" style="vertical-align: middle;">
                <div><strong>Período:</strong> {{ $dataInicio->format('d/m/Y') }} a {{ $dataFim->format('d/m/Y') }} ({{ $tituloPeriodo }})</div>
                <div><strong>Visão:</strong> {{ $visao === 'projetado' ? 'Projetado (Orçado)' : 'Realizado (Executado)' }} &bull; <strong>Filtro:</strong> {{ $statusFiltro === 'concluida' ? 'Concluídas' : 'Todas' }}</div>
                <div><strong>Emissão:</strong> {{ now()->format('d/m/Y H:i') }} &bull; <strong>OSs:</strong> {{ $visitas->count() }}</div>
            </td>
        </tr>
    </table>

    {{-- KPI Cards --}}
    <table class="kpi-table">
        <tr>
            <td class="kpi-card highlight">
                <div class="kpi-title">Faturamento Bruto</div>
                <div class="kpi-value green">R$ {{ number_format($totalFaturado, 2, ',', '.') }}</div>
                <div class="kpi-sub">Total cobrado dos clientes</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Custo Operacional Direto</div>
                <div class="kpi-value red">R$ {{ number_format($totalCustoOperacional, 2, ',', '.') }}</div>
                <div class="kpi-sub">
                    @if($visao === 'projetado' && $provisaoOperacionalContratos > 0)
                        Inclui R$ {{ number_format($provisaoOperacionalContratos, 2, ',', '.') }} provisão CTR
                    @else
                        Insumos + Diárias + Deslocamento + Tributos
                    @endif
                </div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">{{ $visao === 'projetado' ? 'Lucro Bruto Projetado' : 'Lucro Bruto Realizado' }}</div>
                <div class="kpi-value {{ $lucroBrutoTotal >= 0 ? 'green' : 'red' }}">
                    R$ {{ number_format($lucroBrutoTotal, 2, ',', '.') }}
                </div>
                <div class="kpi-sub">Margem Média: <strong>{{ number_format($margemMedia, 1) }}%</strong></div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">{{ $visao === 'projetado' ? 'Resultado Líquido Projetado' : 'Resultado Líquido Realizado' }}</div>
                <div class="kpi-value blue">
                    R$ {{ number_format($lucroLiquidoEstimado, 2, ',', '.') }}
                </div>
                <div class="kpi-sub">
                    Abatendo R$ {{ number_format($despesasGerais, 2, ',', '.') }} gerais
                    @if (($receitasContasPagarDre ?? 0) > 0)
                        | + R$ {{ number_format($receitasContasPagarDre, 2, ',', '.') }} receitas avulsas
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Breakdown dos Custos Diretos --}}
    <div class="costs-summary">
        <table>
            <tr>
                <td><strong>Defensivos:</strong> R$ {{ number_format($totalCustoProdutos, 2, ',', '.') }}</td>
                <td><strong>Diárias:</strong> R$ {{ number_format($totalCustoMaoDeObra, 2, ',', '.') }} @if($visao === 'projetado' && $provisaoDiariasContratos > 0) <span style="font-size: 7px; color: #0284c7;">(Prov: R$ {{ number_format($provisaoDiariasContratos, 2, ',', '.') }})</span> @endif</td>
                <td><strong>Deslocamento:</strong> R$ {{ number_format($totalCustoDeslocamento, 2, ',', '.') }} @if($visao === 'projetado' && $provisaoDeslocamentoContratos > 0) <span style="font-size: 7px; color: #0284c7;">(Prov: R$ {{ number_format($provisaoDeslocamentoContratos, 2, ',', '.') }})</span> @endif</td>
                <td><strong>Gastos Extras:</strong> R$ {{ number_format($totalGastosAdicionais, 2, ',', '.') }}</td>
                <td><strong>Tributos / NF:</strong> R$ {{ number_format($totalImpostos, 2, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    {{-- Conciliação DRE x Fluxo de Caixa --}}
    <div style="width: 100%; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 4px; padding: 6px 10px; margin-bottom: 12px; font-size: 8.5px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 25%;"><strong>Faturamento Total (DRE):</strong> R$ {{ number_format($totalFaturado, 2, ',', '.') }}</td>
                <td style="width: 25%; color: #065f46;"><strong>Recebido no Caixa:</strong> R$ {{ number_format($faturamentoRecebido, 2, ',', '.') }} ({{ $taxaLiquidacaoReceita }}%)</td>
                <td style="width: 25%; color: #92400e;"><strong>A Receber (Pendente):</strong> R$ {{ number_format($faturamentoPendente, 2, ',', '.') }}</td>
                <td style="width: 25%;"><strong>Diárias Pagas / Pend.:</strong> R$ {{ number_format($diariasPagas, 2, ',', '.') }} / R$ {{ number_format($diariasPendentes, 2, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    @if (($despesasContasPagarDre ?? 0) > 0 || ($receitasContasPagarDre ?? 0) > 0 || ($despesasContasPagarExcluidasDre ?? 0) > 0)
        <div class="table-title">Contas a Pagar & Despesas Gerais no DRE (Competência)</div>
        <table class="data-table" style="margin-bottom: 12px;">
            <thead>
                <tr>
                    <th style="width: 75px;">Tipo</th>
                    <th>Categoria</th>
                    <th style="width: 80px;" class="text-center">Lançamentos</th>
                    <th style="width: 110px;" class="text-right">Total no Período</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($contasPagarPorCategoriaDre as $catDre)
                    <tr>
                        <td style="font-weight: bold; color: {{ $catDre['tipo'] === 'receita' ? '#059669' : '#dc2626' }};">
                            {{ strtoupper($catDre['tipo']) }}
                        </td>
                        <td>{{ $catDre['rotulo'] }}</td>
                        <td class="text-center">{{ $catDre['quantidade'] }}</td>
                        <td class="text-right" style="font-weight: bold; color: {{ $catDre['tipo'] === 'receita' ? '#059669' : '#dc2626' }};">
                            {{ $catDre['tipo'] === 'receita' ? '+' : '-' }} R$ {{ number_format($catDre['total'], 2, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center" style="color: #6b7280;">
                            Nenhuma despesa/receita avulsa abatida (todos os registros marcados como já apurados em NF).
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (($despesasContasPagarExcluidasDre ?? 0) > 0)
                <tfoot>
                    <tr>
                        <td colspan="4" style="font-weight: normal; font-size: 8px; color: #1e40af; background: #eff6ff;">
                            <strong>Proteção contra dupla dedução:</strong> {{ $qtdContasPagarExcluidasDre }} lançamento(s) (R$ {{ number_format($despesasContasPagarExcluidasDre, 2, ',', '.') }}) marcado(s) como já apurados nas NFs de O.S./Contratos foram excluídos da dedução no Resultado Líquido.
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    @endif

    @if ($contratosAtivos->isNotEmpty())
        {{-- Contratos Ativos no Período --}}
        <div class="table-title">Contratos Recorrentes Ativos no Período (Preço Fechado)</div>
        <table class="data-table" style="margin-bottom: 12px;">
            <thead>
                <tr>
                    <th style="width: 75px;">Contrato #</th>
                    <th>Cliente</th>
                    <th style="width: 85px;">Periodicidade</th>
                    <th style="width: 50px;" class="text-center">OSs Ciclo</th>
                    <th style="width: 65px;" class="text-right">Receita Bruta</th>
                    <th style="width: 60px;" class="text-right">NFS-e Retida</th>
                    <th style="width: 60px;" class="text-right">Custo OSs</th>
                    @if ($visao === 'projetado')
                        <th style="width: 60px;" class="text-right">Provisão</th>
                        <th style="width: 70px;" class="text-right">Saldo Projetado</th>
                    @else
                        <th style="width: 70px;" class="text-right">Saldo Realizado</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($contratosAtivos as $ctr)
                    @php
                        $saldoExibido = $visao === 'projetado' ? $ctr->saldoProjetado : $ctr->saldoVerbaNoPeriodo($dataInicio, $dataFim);
                    @endphp
                    <tr>
                        <td><strong>{{ $ctr->numero }}</strong></td>
                        <td>{{ $ctr->cliente->nome }}</td>
                        <td>{{ $ctr->modeloCobrancaLabel() }} ({{ $ctr->periodicidadeLabel() }})</td>
                        <td class="text-center">{{ $ctr->visitasExecutadasCount }}/{{ $ctr->visitasPlanejadas }}</td>
                        <td class="text-right">R$ {{ number_format($ctr->receitaNoPeriodo ?? $ctr->valor_total, 2, ',', '.') }}</td>
                        <td class="text-right">
                            @if ($ctr->exige_nota_fiscal && $ctr->percentual_imposto > 0)
                                R$ {{ number_format($ctr->impostoNoPeriodo ?? $ctr->valorImposto(), 2, ',', '.') }}
                            @else
                                Isento
                            @endif
                        </td>
                        <td class="text-right" style="color: #dc2626;">R$ {{ number_format($ctr->custoExecutado, 2, ',', '.') }}</td>
                        @if ($visao === 'projetado')
                            <td class="text-right" style="color: #d97706;">
                                R$ {{ number_format($ctr->provisaoRestante, 2, ',', '.') }}
                            </td>
                        @endif
                        <td class="text-right" style="font-weight: bold; color: {{ $saldoExibido >= 0 ? '#065f46' : '#dc2626' }};">
                            R$ {{ number_format($saldoExibido, 2, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">TOTAL CONTRATOS ({{ $contratosAtivos->count() }})</td>
                    <td class="text-right">R$ {{ number_format($faturamentoContratos, 2, ',', '.') }}</td>
                    <td class="text-right">R$ {{ number_format($impostosContratos, 2, ',', '.') }}</td>
                    <td class="text-right" style="color: #dc2626;">R$ {{ number_format($contratosAtivos->sum('custoExecutado'), 2, ',', '.') }}</td>
                    @if ($visao === 'projetado')
                        <td class="text-right" style="color: #d97706;">R$ {{ number_format($provisaoOperacionalContratos, 2, ',', '.') }}</td>
                        <td class="text-right">R$ {{ number_format($contratosAtivos->sum('saldoProjetado'), 2, ',', '.') }}</td>
                    @else
                        <td class="text-right">R$ {{ number_format($contratosAtivos->sum(fn($c) => $c->saldoVerbaNoPeriodo($dataInicio, $dataFim)), 2, ',', '.') }}</td>
                    @endif
                </tr>
            </tfoot>
        </table>
    @endif

    {{-- Tabela Detalhada de OS --}}
    <div class="table-title">Detalhamento Unitário por Ordem de Serviço</div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 44px;">OS #</th>
                <th style="width: 54px;">Data</th>
                <th>Cliente</th>
                <th style="width: 80px;">Serviço</th>
                <th style="width: 80px;">Técnico</th>
                <th style="width: 55px;" class="text-center">Status</th>
                <th style="width: 58px;" class="text-right">Faturado</th>
                <th style="width: 52px;" class="text-center">Recebimento</th>
                <th style="width: 50px;" class="text-right">Insumos</th>
                <th style="width: 54px;" class="text-right">Mão de Obra</th>
                <th style="width: 45px;" class="text-right">Desloc.</th>
                <th style="width: 48px;" class="text-right">Extras</th>
                <th style="width: 48px;" class="text-right">Imposto</th>
                <th style="width: 58px;" class="text-right">Lucro Bruto</th>
                <th style="width: 38px;" class="text-right">Margem</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($visitas as $v)
                @php
                    $badgeClass = match ($v->status) {
                        'concluida' => 'badge-success',
                        'em_andamento' => 'badge-warning',
                        'agendada' => 'badge-info',
                        'cancelada' => 'badge-neutral',
                        default => 'badge-neutral',
                    };
                @endphp
                <tr>
                    <td>
                        <strong>#{{ $v->id }}</strong>
                        @if ($v->contrato)
                            <div style="font-size: 7px; color: #0284c7;">[{{ $v->contrato->numero }}]</div>
                        @elseif ($v->comodato)
                            <div style="font-size: 7px; color: #23b4eb;">[COMODATO]</div>
                        @endif
                    </td>
                    <td>{{ $v->data_hora ? $v->data_hora->format('d/m/Y') : '—' }}</td>
                    <td>
                        <strong>{{ $v->cliente->nome }}</strong>
                        <div style="font-size: 7.5px; color: #6b7280;">{{ $v->cliente->cidade_estado }}</div>
                    </td>
                    <td>{{ $v->tipoServicoLabel() }}</td>
                    <td>{{ $v->tecnico?->nome ?? 'Não atribuído' }}</td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">{{ $v->statusLabel() }}</span>
                    </td>
                    <td class="text-right">
                        @if ($v->ehMensalidadeFixa())
                            <span style="color: #0284c7; font-size: 7.5px; font-weight: bold;">Incluso CTR</span>
                        @else
                            R$ {{ number_format($v->valor_cobrado, 2, ',', '.') }}
                        @endif
                    </td>
                    <td class="text-center">
                        @php $st = $v->statusRecebimento(); @endphp
                        @if ($st === 'contrato')
                            <span class="badge badge-info">{{ $v->contrato?->ehAtendimentoUnico() ? 'Pontual CTR' : ($v->contrato?->ehParcelado() ? 'Parcelado CTR' : ($v->contrato?->ehCobrancaUnica() ? 'Pgto Único CTR' : 'Mensalidade')) }}</span>
                        @elseif ($st === 'pago')
                            <span class="badge badge-success">Recebido</span>
                        @elseif ($st === 'pendente')
                            <span class="badge badge-warning">A Receber</span>
                        @elseif ($st === 'isento')
                            <span class="badge badge-neutral">Isento</span>
                        @else
                            <span class="badge badge-neutral">Cancelado</span>
                        @endif
                    </td>
                    <td class="text-right">R$ {{ number_format($v->custo_produtos, 2, ',', '.') }}</td>
                    <td class="text-right"><strong>R$ {{ number_format($v->custo_mao_de_obra, 2, ',', '.') }}</strong></td>
                    <td class="text-right">R$ {{ number_format($v->custo_deslocamento, 2, ',', '.') }}</td>
                    <td class="text-right">
                        @if ($v->gastos_adicionais > 0)
                            R$ {{ number_format($v->gastos_adicionais, 2, ',', '.') }}
                            @if ($v->motivo_gastos_adicionais)
                                <div style="font-size: 6.5px; color: #6b7280;">{{ $v->motivo_gastos_adicionais }}</div>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-right">
                        @if ($v->ehMensalidadeFixa())
                            <span style="color: #0284c7; font-size: 7.5px;">Retido CTR</span>
                        @else
                            R$ {{ number_format($v->valor_imposto, 2, ',', '.') }}
                        @endif
                    </td>
                    <td class="text-right" style="font-weight: bold; color: {{ $v->ehMensalidadeFixa() ? '#0284c7' : ($v->lucro_bruto >= 0 ? '#065f46' : '#dc2626') }};">
                        @if ($v->ehMensalidadeFixa())
                            <span style="font-size: 7.5px;">Coberto CTR</span>
                        @else
                            R$ {{ number_format($v->lucro_bruto, 2, ',', '.') }}
                        @endif
                    </td>
                    <td class="text-right">
                        @if ($v->ehMensalidadeFixa())
                            <span style="color: #0284c7; font-size: 7.5px;">Contrato</span>
                        @else
                            {{ number_format($v->margemPercentual(), 1) }}%
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="15" class="text-center" style="padding: 15px; color: #6b7280;">
                        Nenhuma Ordem de Serviço encontrada para o período selecionado.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6">TOTAIS CONSOLIDADOS ({{ $visitas->count() }} OSs)</td>
                <td class="text-right">R$ {{ number_format($totalFaturado, 2, ',', '.') }}</td>
                <td class="text-center" style="font-size: 7px; color: #065f46;">
                    R$ {{ number_format($faturamentoRecebido, 2, ',', '.') }}
                </td>
                <td class="text-right">R$ {{ number_format($totalCustoProdutos, 2, ',', '.') }}</td>
                <td class="text-right">R$ {{ number_format($totalCustoMaoDeObra, 2, ',', '.') }}</td>
                <td class="text-right">R$ {{ number_format($totalCustoDeslocamento, 2, ',', '.') }}</td>
                <td class="text-right">R$ {{ number_format($totalGastosAdicionais, 2, ',', '.') }}</td>
                <td class="text-right">R$ {{ number_format($totalImpostos, 2, ',', '.') }}</td>
                <td class="text-right" style="color: {{ $lucroBrutoTotal >= 0 ? '#065f46' : '#dc2626' }};">
                    R$ {{ number_format($lucroBrutoTotal, 2, ',', '.') }}
                </td>
                <td class="text-right">{{ number_format($margemMedia, 1) }}%</td>
            </tr>
        </tfoot>
    </table>

    {{-- Footer --}}
    <table style="width: 100%; border-top: 1px solid #e5e7eb; padding-top: 5px; font-size: 7.5px; color: #9ca3af;">
        <tr>
            <td>ERP Alaris &bull; Relatório Confidencial Administrativo de Lucro Bruto e Custos Operacionais</td>
            <td style="text-align: right;">Documento Gerado no Backend &bull; Alaris Service</td>
        </tr>
    </table>

</body>
</html>
