@extends('layouts.app')

@section('title', 'Contas a Pagar')

@section('content')
    <div class="space-y-6">

        {{-- Top Controls & Month Filter --}}
        <div class="card p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        <svg class="w-6 h-6 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                        Contas a Pagar & Despesas Gerais
                    </h2>
                    <p class="text-sm mt-1" style="color: var(--color-surface-400);">
                        Controle dedicado para contas, boletos, materiais e receitas/despesas administrativas por vencimento e competência.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                    <form method="GET" action="{{ route('contas-pagar.index') }}">
                        @if ($busca !== '')
                            <input type="hidden" name="busca" value="{{ $busca }}">
                        @endif
                        @if ($tipo)
                            <input type="hidden" name="tipo" value="{{ $tipo }}">
                        @endif
                        @if ($status)
                            <input type="hidden" name="status" value="{{ $status }}">
                        @endif
                        @if ($categoria)
                            <input type="hidden" name="categoria" value="{{ $categoria }}">
                        @endif
                        @if ($meioPagamentoId)
                            <input type="hidden" name="meio_pagamento_id" value="{{ $meioPagamentoId }}">
                        @endif
                        @if ($situacaoVencimento)
                            <input type="hidden" name="situacao_vencimento" value="{{ $situacaoVencimento }}">
                        @endif
                        @if ($campoData !== 'vencimento')
                            <input type="hidden" name="campo_data" value="{{ $campoData }}">
                        @endif
                        <x-month-picker :value="$mes" />
                    </form>

                    @permissao('contas_pagar.criar')
                        <button type="button" onclick="abrirModalNovaConta()" class="btn btn-primary text-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Novo Lançamento
                        </button>
                    @endpermissao
                </div>
            </div>

            {{-- Financial Stat Cards --}}
            @permissao('contas_pagar.acessar_dados')
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5 lg:gap-4">
                    {{-- Saldo Realizado --}}
                    <div class="stat-card">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="stat-label">Saldo Realizado (Mês)</span>
                                <div class="stat-value whitespace-nowrap {{ $saldoRealizado >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                    R$ {{ number_format($saldoRealizado, 2, ',', '.') }}
                                </div>
                                <div class="stat-helper">Receitas pagas menos despesas pagas</div>
                            </div>
                            <div class="stat-icon" style="background: rgba(16,185,129,.12); color: var(--color-success);">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 6l3 18h12l3-18H3z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Receitas --}}
                    <div class="stat-card">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="stat-label text-emerald-400">Receitas Realizadas</span>
                                <div class="stat-value whitespace-nowrap text-emerald-400">
                                    R$ {{ number_format($receitasPagas, 2, ',', '.') }}
                                </div>
                                <div class="stat-helper">A receber: <strong class="text-white whitespace-nowrap">R$
                                        {{ number_format($receitasPendentes, 2, ',', '.') }}</strong></div>
                            </div>
                            <div class="stat-icon" style="background: rgba(16,185,129,.12); color: var(--color-success);">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M7 11l5-5m0 0l5 5m-5-5v12" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Despesas --}}
                    <div class="stat-card">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="stat-label text-rose-400">Despesas Pagas</span>
                                <div class="stat-value whitespace-nowrap text-rose-400">
                                    R$ {{ number_format($despesasPagas, 2, ',', '.') }}
                                </div>
                                <div class="stat-helper">A pagar: <strong class="text-white whitespace-nowrap">R$
                                        {{ number_format($despesasPendentes, 2, ',', '.') }}</strong></div>
                            </div>
                            <div class="stat-icon" style="background: rgba(239,68,68,.12); color: var(--color-danger);">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 13l-5 5m0 0l-5-5m5 5V6" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Saldo Projetado --}}
                    <div class="stat-card">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="stat-label text-blue-400">Saldo Projetado Final</span>
                                <div class="stat-value whitespace-nowrap {{ $saldoProjetado >= 0 ? 'text-blue-400' : 'text-rose-400' }}">
                                    R$ {{ number_format($saldoProjetado, 2, ',', '.') }}
                                </div>
                                <div class="stat-helper">Considerando todos os pendentes</div>
                            </div>
                            <div class="stat-icon" style="background: rgba(43,143,255,.12); color: var(--color-primary-400);">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Painel Global de Vencimentos & Boletos --}}
                <div class="mt-5 p-4 rounded-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                    style="background: var(--color-surface-950); border: 1px solid var(--color-surface-800);">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="p-2.5 rounded-lg {{ $vencidasQtd > 0 ? 'bg-rose-500/15 text-rose-400' : 'bg-sky-500/10 text-sky-400' }} shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h4 class="text-xs font-bold text-white uppercase tracking-wider">
                                    Radar de Vencimentos & Boletos (Geral)
                                </h4>
                                @if ($vencidasQtd > 0)
                                    <span class="badge badge-danger text-[10px]">{{ $vencidasQtd }} {{ $vencidasQtd === 1 ? 'Vencida' : 'Vencidas' }}</span>
                                @endif
                                @if ($venceHojeQtd > 0)
                                    <span class="badge badge-warning text-[10px]">{{ $venceHojeQtd }} {{ $venceHojeQtd === 1 ? 'Vence Hoje' : 'Vencem Hoje' }}</span>
                                @endif
                            </div>
                            <p class="text-xs mt-1 flex flex-wrap items-center gap-x-3 gap-y-1" style="color: var(--color-surface-400);">
                                <span>
                                    Em atraso:
                                    <strong class="{{ $vencidasQtd > 0 ? 'text-rose-400' : 'text-white' }}">
                                        {{ $vencidasQtd }} (R$ {{ number_format($vencidasValor, 2, ',', '.') }})
                                    </strong>
                                </span>
                                <span>&bull;</span>
                                <span>
                                    Vencem hoje:
                                    <strong class="{{ $venceHojeQtd > 0 ? 'text-amber-400' : 'text-white' }}">
                                        {{ $venceHojeQtd }} (R$ {{ number_format($venceHojeValor, 2, ',', '.') }})
                                    </strong>
                                </span>
                                <span>&bull;</span>
                                <span>
                                    Próximos 7 dias:
                                    <strong class="text-sky-400">
                                        {{ $proximos7DiasQtd }} (R$ {{ number_format($proximos7DiasValor, 2, ',', '.') }})
                                    </strong>
                                </span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('contas-pagar.index', ['mes' => $mes, 'situacao_vencimento' => 'vencidas', 'todos_meses' => 1]) }}"
                            class="btn btn-sm text-xs {{ $situacaoVencimento === 'vencidas' ? 'btn-danger-soft' : 'btn-secondary' }}">
                            Ver Vencidas ({{ $vencidasQtd }})
                        </a>
                        <a href="{{ route('contas-pagar.index', ['mes' => $mes, 'situacao_vencimento' => 'vence_hoje', 'todos_meses' => 1]) }}"
                            class="btn btn-sm text-xs {{ $situacaoVencimento === 'vence_hoje' ? 'btn-primary' : 'btn-secondary' }}">
                            Vencem Hoje ({{ $venceHojeQtd }})
                        </a>
                    </div>
                </div>
            @endpermissao
        </div>

        {{-- Barra de Filtros --}}
        <div class="card p-4 space-y-3">
            <form method="GET" action="{{ route('contas-pagar.index') }}"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="mes" value="{{ $mes }}">

                <div class="sm:col-span-2 lg:col-span-3 min-w-0">
                    <label class="form-label text-[11px] mb-1" for="filtro_busca">Buscar lançamento</label>
                    <div class="relative">
                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                            style="color: var(--color-surface-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" id="filtro_busca" name="busca" value="{{ $busca }}"
                            placeholder="Descrição, fornecedor, nº boleto..." class="form-input w-full !pl-10">
                    </div>
                </div>

                <div class="lg:col-span-2 min-w-0">
                    <label class="form-label text-[11px] mb-1" for="filtro_categoria">Categoria</label>
                    <select id="filtro_categoria" name="categoria" class="form-select w-full" onchange="this.form.submit()">
                        <option value="">Todas categorias...</option>
                        @foreach ($categoriasFiltro as $chaveCat => $rotuloCat)
                            <option value="{{ $chaveCat }}" {{ $categoria === $chaveCat ? 'selected' : '' }}>
                                {{ $rotuloCat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2 min-w-0">
                    <label class="form-label text-[11px] mb-1" for="filtro_meio_pagamento">Meio Pagamento</label>
                    <select id="filtro_meio_pagamento" name="meio_pagamento_id" class="form-select w-full" onchange="this.form.submit()">
                        <option value="">Todos...</option>
                        @foreach ($meiosPagamento as $meio)
                            <option value="{{ $meio->id }}" {{ (string) $meioPagamentoId === (string) $meio->id ? 'selected' : '' }}>
                                {{ $meio->nome }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-1 min-w-0">
                    <label class="form-label text-[11px] mb-1" for="filtro_tipo">Tipo</label>
                    <select id="filtro_tipo" name="tipo" class="form-select w-full" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <option value="despesa" {{ $tipo === 'despesa' ? 'selected' : '' }}>Despesa</option>
                        <option value="receita" {{ $tipo === 'receita' ? 'selected' : '' }}>Receita</option>
                    </select>
                </div>

                <div class="lg:col-span-2 min-w-0">
                    <label class="form-label text-[11px] mb-1" for="filtro_status">Status</label>
                    <select id="filtro_status" name="status" class="form-select w-full" onchange="this.form.submit()">
                        <option value="">Todos os status</option>
                        <option value="pendente" {{ $status === 'pendente' ? 'selected' : '' }}>Pendente</option>
                        <option value="pago" {{ $status === 'pago' ? 'selected' : '' }}>Pago</option>
                        <option value="cancelado" {{ $status === 'cancelado' ? 'selected' : '' }}>Cancelado</option>
                    </select>
                </div>

                <div class="lg:col-span-2 min-w-0">
                    <label class="form-label text-[11px] mb-1" for="filtro_situacao_vencimento">Vencimento</label>
                    <select id="filtro_situacao_vencimento" name="situacao_vencimento" class="form-select w-full" onchange="this.form.submit()">
                        <option value="">Todas situações</option>
                        <option value="vencidas" {{ $situacaoVencimento === 'vencidas' ? 'selected' : '' }}>Vencidas</option>
                        <option value="vence_hoje" {{ $situacaoVencimento === 'vence_hoje' ? 'selected' : '' }}>Vence Hoje</option>
                        <option value="a_vencer" {{ $situacaoVencimento === 'a_vencer' ? 'selected' : '' }}>A Vencer</option>
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-12 flex flex-wrap items-center justify-between gap-3 pt-2 border-t"
                    style="border-color: var(--color-surface-800);">
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-white select-none">
                            <input type="checkbox" name="todos_meses" value="1"
                                {{ $todosMeses ? 'checked' : '' }} onchange="this.form.submit()"
                                class="form-checkbox rounded">
                            <span>Listar em todos os meses (ignorar filtro do mês selecionado)</span>
                        </label>

                        <div class="flex items-center gap-2 text-xs" style="color: var(--color-surface-400);">
                            <label for="filtro_campo_data" class="whitespace-nowrap">Eixo do mês:</label>
                            <select id="filtro_campo_data" name="campo_data" class="form-select !py-1 !px-2 text-xs" onchange="this.form.submit()">
                                <option value="vencimento" {{ $campoData === 'vencimento' ? 'selected' : '' }}>Data de Vencimento</option>
                                <option value="competencia" {{ $campoData === 'competencia' ? 'selected' : '' }}>Data de Competência</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($temFiltroAtivo)
                            <a href="{{ route('contas-pagar.index', ['mes' => $mes]) }}"
                                class="btn btn-outline btn-sm py-2 px-2.5 text-xs shrink-0" title="Limpar filtros">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Limpar filtros</span>
                            </a>
                        @endif
                        <button type="submit" class="btn btn-secondary btn-sm text-xs shrink-0">
                            Filtrar
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Transactions Table --}}
        <div class="card overflow-hidden">
            <div class="card-header flex-wrap gap-2">
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="text-sm font-semibold text-white">
                        Extrato de Contas a Pagar —
                        {{ $todosMeses ? 'Todo o Histórico' : \Carbon\Carbon::parse($mes . '-01')->translatedFormat('F \d\e Y') }}
                    </h3>
                    @if ($temFiltroAtivo)
                        <span class="badge badge-info text-[10px]">Filtro ativo</span>
                    @endif
                </div>
                <span class="badge badge-neutral">{{ $contas->total() }} {{ $contas->total() === 1 ? 'lançamento' : 'lançamentos' }}</span>
            </div>

            @if ($temFiltroAtivo && $resumoFiltrado)
                <div class="px-4 sm:px-6 py-2.5 border-b flex flex-wrap items-center justify-between gap-3 text-xs"
                    style="background: var(--color-surface-950); border-color: var(--color-surface-800);">
                    <span class="font-medium" style="color: var(--color-surface-400);">
                        Totais dos lançamentos filtrados ({{ $contas->total() }}):
                    </span>
                    <div class="flex flex-wrap items-center gap-4">
                        <span>Receitas: <strong class="text-emerald-400">+ R$ {{ number_format($resumoFiltrado['receitas'], 2, ',', '.') }}</strong></span>
                        <span>Despesas: <strong class="text-rose-400">- R$ {{ number_format($resumoFiltrado['despesas'], 2, ',', '.') }}</strong></span>
                        <span>Saldo do Filtro: <strong class="{{ $resumoFiltrado['saldo'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">R$ {{ number_format($resumoFiltrado['saldo'], 2, ',', '.') }}</strong></span>
                    </div>
                </div>
            @endif

            @if ($contas->isEmpty())
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                    </div>
                    <h4 class="empty-state-title">Nenhuma conta lançada</h4>
                    <p class="empty-state-desc">
                        {{ $temFiltroAtivo ? 'Nenhum lançamento encontrado para os filtros selecionados.' : 'Não há contas, boletos, materiais ou receitas registradas no período selecionado.' }}
                    </p>
                    @if ($temFiltroAtivo)
                        <a href="{{ route('contas-pagar.index', ['mes' => $mes]) }}" class="btn btn-secondary btn-sm mt-3">
                            Limpar Filtros
                        </a>
                    @else
                        @permissao('contas_pagar.criar')
                            <button type="button" onclick="abrirModalNovaConta()" class="btn btn-primary btn-sm mt-3">
                                Cadastrar Lançamento
                            </button>
                        @endpermissao
                    @endif
                </div>
            @else
                {{-- Barra de Ações em Massa --}}
                <div id="barra-acoes-massa" class="hidden px-4 sm:px-6 py-2.5 border-b flex flex-wrap items-center justify-between gap-3 text-xs"
                    style="background: rgba(20, 112, 245, 0.08); border-color: rgba(20, 112, 245, 0.25);">
                    <div class="flex items-center gap-2 text-white font-medium">
                        <span class="w-2 h-2 rounded-full bg-primary-400 animate-pulse"></span>
                        <span id="contador-selecionados" class="font-bold text-primary-300">0</span>
                        <span id="texto-selecionados">lançamentos selecionados</span>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        @permissao('contas_pagar.alterar_status')
                            <button type="button" onclick="executarAcaoEmMassa('liquidar')"
                                class="btn btn-success-soft btn-sm text-xs flex items-center gap-1.5"
                                title="Marcar lançamentos selecionados como Pagos">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Liquidar Lançamentos</span>
                            </button>
                            <button type="button" onclick="executarAcaoEmMassa('reabrir')"
                                class="btn btn-ghost btn-sm text-xs flex items-center gap-1.5"
                                title="Reabrir lançamentos selecionados (Pendente)">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Reabrir</span>
                            </button>
                        @endpermissao

                        @permissao('contas_pagar.deletar')
                            <button type="button" onclick="executarAcaoEmMassa('excluir')"
                                class="btn btn-danger-soft btn-sm text-xs flex items-center gap-1.5"
                                title="Excluir permanentemente os lançamentos selecionados">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>Excluir</span>
                            </button>
                        @endpermissao

                        <button type="button" onclick="desmarcarTodasContas()"
                            class="btn btn-secondary btn-sm text-xs" title="Desmarcar todos">
                            Desmarcar
                        </button>
                    </div>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="w-10 text-center">
                                    <input type="checkbox" id="check-todas-contas"
                                        class="rounded cursor-pointer w-4 h-4"
                                        style="accent-color: var(--color-primary-600);"
                                        title="Selecionar todos os lançamentos">
                                </th>
                                <th>Status</th>
                                <th>Tipo</th>
                                <th>Categoria / Descrição</th>
                                <th>Fornecedor / Pagamento</th>
                                <th>Vencimento</th>
                                @permissao('contas_pagar.acessar_dados')
                                    <th class="text-right">Valor (R$)</th>
                                @endpermissao
                                <th class="text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($contas as $conta)
                                @php
                                    $situacao = $conta->situacaoVencimento();
                                    $diasAtraso = $conta->diasEmAtraso();
                                @endphp
                                <tr class="animate-fadeIn tr-conta" id="row-conta-{{ $conta->id }}">
                                    <td class="w-10 text-center">
                                        <input type="checkbox" value="{{ $conta->id }}"
                                            class="checkbox-conta rounded cursor-pointer w-4 h-4"
                                            style="accent-color: var(--color-primary-600);"
                                            onchange="atualizarBarraAcoesMassa()">
                                    </td>
                                    <td>
                                        <div class="flex flex-col items-start gap-1">
                                            @if ($conta->status === 'pago')
                                                <span class="badge badge-success">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Pago
                                                </span>
                                            @elseif ($conta->status === 'pendente')
                                                <span class="badge badge-warning">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    Pendente
                                                </span>
                                            @else
                                                <span class="badge badge-neutral">
                                                    Cancelado
                                                </span>
                                            @endif

                                            @if ($situacao === 'vencida')
                                                <span class="badge badge-danger text-[10px]">
                                                    Vencida há {{ $diasAtraso }} {{ $diasAtraso === 1 ? 'dia' : 'dias' }}
                                                </span>
                                            @elseif ($situacao === 'vence_hoje')
                                                <span class="badge badge-info text-[10px]">
                                                    Vence hoje
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-xs font-bold uppercase {{ $conta->tipo === 'receita' ? 'text-emerald-400' : 'text-rose-400' }}">
                                            {{ $conta->tipo }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <strong class="text-white">{{ $conta->descricao }}</strong>
                                            @if ($conta->ehParceladoOuRecorrente())
                                                <span class="badge {{ $conta->tipo_lancamento === 'recorrente' ? 'badge-purple' : 'badge-info' }} text-[10px]">
                                                    {{ $conta->tipo_lancamento === 'recorrente' ? 'Recorrente' : 'Parcela' }} {{ $conta->parcela_atual }}/{{ $conta->total_parcelas }}
                                                </span>
                                            @endif
                                            @if ($conta->ja_contabilizado_dre)
                                                <span class="badge badge-neutral text-[10px]"
                                                    title="Não abatido novamente no DRE para evitar duplicidade com Tributos/NF de O.S. e Contratos">
                                                    Já apurado NF (fora do DRE)
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5" style="color: var(--color-surface-400);">
                                            <span>{{ \App\Models\ContaPagar::labelCategoria($conta->categoria) }}</span>
                                            @if ($conta->numero_documento)
                                                <span>&bull; Doc/Boleto: {{ $conta->numero_documento }}</span>
                                            @endif
                                        </div>
                                        @if ($conta->observacoes)
                                            <span class="text-[11px] block mt-0.5 truncate max-w-xs" style="color: var(--color-surface-500);"
                                                title="{{ $conta->observacoes }}">
                                                {{ $conta->observacoes }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="text-xs text-white block font-medium">
                                            {{ $conta->fornecedor_favorecido ?: 'Geral / Diversos' }}
                                        </span>
                                        @if ($conta->meioPagamento)
                                            <span class="text-[11px] block mt-0.5" style="color: var(--color-surface-400);">
                                                {{ $conta->meioPagamento->nome }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-xs">
                                        <span class="font-semibold block {{ $situacao === 'vencida' ? 'text-rose-400' : ($situacao === 'vence_hoje' ? 'text-amber-400' : '') }}"
                                            style="{{ ! in_array($situacao, ['vencida', 'vence_hoje'], true) ? 'color: var(--color-surface-300);' : '' }}">
                                            {{ $conta->data_vencimento ? $conta->data_vencimento->format('d/m/Y') : '—' }}
                                        </span>
                                        <span class="text-[11px] block" style="color: var(--color-surface-500);">
                                            Comp: {{ $conta->data_competencia ? $conta->data_competencia->format('d/m/Y') : '—' }}
                                        </span>
                                        @if ($conta->status === 'pago' && $conta->data_pagamento)
                                            <span class="text-[11px] block text-emerald-500">
                                                Pago: {{ $conta->data_pagamento->format('d/m/Y') }}
                                            </span>
                                        @endif
                                    </td>
                                    @permissao('contas_pagar.acessar_dados')
                                        <td class="text-right font-bold whitespace-nowrap {{ $conta->tipo === 'receita' ? 'text-emerald-400' : 'text-rose-400' }}">
                                            {{ $conta->tipo === 'receita' ? '+' : '-' }} R$
                                            {{ number_format((float) $conta->valor, 2, ',', '.') }}
                                        </td>
                                    @endpermissao
                                    <td class="text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            @permissao('contas_pagar.alterar_status')
                                                @if ($conta->status === 'pendente')
                                                    <form action="{{ route('contas-pagar.status', $conta) }}" method="POST" class="inline">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status" value="pago">
                                                        <button type="submit" class="btn btn-success-soft btn-sm"
                                                            title="Confirmar pagamento / recebimento">
                                                            Liquidar
                                                        </button>
                                                    </form>
                                                @elseif ($conta->status === 'pago')
                                                    <form action="{{ route('contas-pagar.status', $conta) }}" method="POST" class="inline">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status" value="pendente">
                                                        <button type="submit" class="btn btn-ghost btn-sm"
                                                            title="Reabrir lançamento">
                                                            Reabrir
                                                        </button>
                                                    </form>
                                                @endif
                                            @endpermissao

                                            @permissao('contas_pagar.editar')
                                                @php
                                                    $payloadConta = [
                                                        'action' => route('contas-pagar.update', $conta),
                                                        'tipo' => $conta->tipo,
                                                        'categoria' => $conta->categoria,
                                                        'descricao' => $conta->descricao,
                                                        'fornecedor_favorecido' => $conta->fornecedor_favorecido ?? '',
                                                        'numero_documento' => $conta->numero_documento ?? '',
                                                        'meio_pagamento_id' => $conta->meio_pagamento_id ? (string) $conta->meio_pagamento_id : '',
                                                        'valor' => number_format((float) $conta->valor, 2, '.', ''),
                                                        'status' => $conta->status,
                                                        'data_competencia' => $conta->data_competencia?->toDateString() ?? '',
                                                        'data_vencimento' => $conta->data_vencimento?->toDateString() ?? '',
                                                        'data_pagamento' => $conta->data_pagamento?->toDateString() ?? '',
                                                        'observacoes' => $conta->observacoes ?? '',
                                                        'ja_contabilizado_dre' => (bool) $conta->ja_contabilizado_dre,
                                                        'grupo_recorrencia_id' => $conta->grupo_recorrencia_id,
                                                        'parcela_atual' => $conta->parcela_atual,
                                                        'total_parcelas' => $conta->total_parcelas,
                                                        'tipo_lancamento' => $conta->tipo_lancamento,
                                                    ];
                                                @endphp
                                                <button type="button"
                                                    onclick='abrirModalEditarConta(@json($payloadConta))'
                                                    class="btn btn-secondary btn-sm"
                                                    title="Editar lançamento">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </button>
                                            @endpermissao

                                            @permissao('contas_pagar.deletar')
                                                <form id="del-conta-{{ $conta->id }}"
                                                    action="{{ route('contas-pagar.destroy', $conta) }}" method="POST"
                                                    class="inline">
                                                    @csrf @method('DELETE')
                                                </form>
                                                <button type="button" onclick="confirmDelete('del-conta-{{ $conta->id }}')"
                                                    class="btn btn-danger-soft btn-sm" title="Excluir">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            @endpermissao
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($contas->hasPages())
                    <div class="p-4" style="border-top: 1px solid var(--color-surface-800);">
                        {{ $contas->links() }}
                    </div>
                @endif
            @endif
        </div>

    </div>

    @permissao('contas_pagar.criar')
        {{-- Modal Novo Lançamento --}}
        <div id="modal-nova-conta" class="modal-backdrop hidden"
            onclick="if(event.target === this) this.classList.add('hidden')">
            <div class="modal-card" style="max-width: 42rem;">
                <div class="card-header">
                    <h3 class="text-base font-bold text-white">Novo Lançamento em Contas a Pagar</h3>
                    <button type="button" onclick="document.getElementById('modal-nova-conta').classList.add('hidden')"
                        class="btn btn-ghost btn-sm p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form action="{{ route('contas-pagar.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label" for="nova_tipo">Tipo *</label>
                            <select name="tipo" id="nova_tipo" class="form-select" required onchange="sincronizarCategoriaPadraoNovaConta()">
                                <option value="despesa" selected>Despesa (Conta, Boleto, Material)</option>
                                <option value="receita">Receita (Entrada Avulsa / Reembolso)</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="nova_categoria">Categoria *</label>
                            <select name="categoria" id="nova_categoria" class="form-select" required onchange="toggleCategoriaCustom('nova')">
                                <optgroup label="Despesas (Contas, Boletos, Materiais)">
                                    @foreach ($categoriasAgrupadas['despesa'] as $chave => $rotulo)
                                        <option value="{{ $chave }}">{{ $rotulo }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Receitas Gerais">
                                    @foreach ($categoriasAgrupadas['receita'] as $chave => $rotulo)
                                        <option value="{{ $chave }}">{{ $rotulo }}</option>
                                    @endforeach
                                </optgroup>
                                <option value="__custom__">+ Outra categoria personalizada...</option>
                            </select>
                        </div>
                    </div>

                    <div id="wrapper-nova-categoria-custom" class="hidden">
                        <label class="form-label" for="nova_categoria_personalizada">Nome da Categoria Personalizada *</label>
                        <input type="text" name="categoria_personalizada" id="nova_categoria_personalizada"
                            class="form-input" placeholder="Ex: Telefonia Móvel, Frete, Licenças">
                    </div>

                    <div>
                        <label class="form-label" for="nova_descricao">Descrição *</label>
                        <input type="text" name="descricao" id="nova_descricao" class="form-input"
                            placeholder="Ex: Boleto Energia Equatorial, Compra de Materiais, Aluguel Sala" required>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="form-label" for="nova_fornecedor">Fornecedor / Favorecido</label>
                            <input type="text" name="fornecedor_favorecido" id="nova_fornecedor" class="form-input"
                                placeholder="Ex: Equatorial, Atacadão, Imobiliária">
                        </div>
                        <div>
                            <label class="form-label" for="nova_meio_pagamento">Meio de Pagamento</label>
                            <select name="meio_pagamento_id" id="nova_meio_pagamento" class="form-select">
                                <option value="">Selecionar...</option>
                                @foreach ($meiosPagamento as $meio)
                                    <option value="{{ $meio->id }}">{{ $meio->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="nova_documento">Nº Boleto / NF / Documento</label>
                            <input type="text" name="numero_documento" id="nova_documento" class="form-input"
                                placeholder="Linha digitável, NF ou código">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label" for="nova_valor">Valor (R$) *</label>
                            <input type="number" step="0.01" min="0.01" name="valor" id="nova_valor"
                                class="form-input" placeholder="0.00" required oninput="atualizarPreviewParcelamento()">
                        </div>
                        <div>
                            <label class="form-label" for="nova_status">Status *</label>
                            <select name="status" id="nova_status" class="form-select" required onchange="toggleDataPagamento('nova')">
                                <option value="pendente" selected>Pendente / A Vencer</option>
                                <option value="pago">Já Liquidado / Pago</option>
                            </select>
                        </div>
                    </div>

                    <div id="grid-nova-datas" class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                        <div>
                            <label class="form-label" for="nova_data_vencimento">Vencimento *</label>
                            <input type="date" name="data_vencimento" id="nova_data_vencimento"
                                value="{{ now()->format('Y-m-d') }}" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label" for="nova_data_competencia">Competência *</label>
                            <input type="date" name="data_competencia" id="nova_data_competencia"
                                value="{{ now()->format('Y-m-d') }}" class="form-input" required>
                        </div>
                        <div id="wrapper-nova-data-pagamento" class="hidden">
                            <label class="form-label" for="nova_data_pagamento">Data Pagamento</label>
                            <input type="date" name="data_pagamento" id="nova_data_pagamento"
                                value="{{ now()->format('Y-m-d') }}" class="form-input">
                        </div>
                    </div>

                    {{-- Parcelamento / Recorrência --}}
                    <div class="p-3.5 rounded-lg space-y-3" style="background: var(--color-surface-950); border: 1px solid var(--color-surface-800);">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="form-label" for="nova_tipo_lancamento">Repetição / Parcelamento</label>
                                <select name="tipo_lancamento" id="nova_tipo_lancamento" class="form-select" onchange="toggleParcelamentoNovaConta()">
                                    <option value="unico" selected>Lançamento Único (À vista)</option>
                                    <option value="parcelado">Parcelado (N parcelas mensais)</option>
                                    <option value="recorrente">Recorrente Mensal (N meses fixos)</option>
                                </select>
                            </div>
                            <div id="wrapper-nova-total-parcelas" class="hidden">
                                <label class="form-label" for="nova_total_parcelas">Quantidade de Meses / Parcelas *</label>
                                <input type="number" min="2" max="120" name="total_parcelas" id="nova_total_parcelas"
                                    value="2" class="form-input" oninput="atualizarPreviewParcelamento()">
                            </div>
                        </div>

                        <div id="wrapper-nova-modo-parcelado" class="hidden space-y-2">
                            <div id="grupo-modo-valor-parcelado">
                                <label class="form-label">Como aplicar o valor informado?</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <label class="flex items-center gap-2 text-xs text-white cursor-pointer p-2 rounded-lg border"
                                        style="border-color: var(--color-surface-800);">
                                        <input type="radio" name="modo_valor_parcelado" value="dividir" checked onchange="atualizarPreviewParcelamento()">
                                        <span>Dividir o valor total entre as parcelas</span>
                                    </label>
                                    <label class="flex items-center gap-2 text-xs text-white cursor-pointer p-2 rounded-lg border"
                                        style="border-color: var(--color-surface-800);">
                                        <input type="radio" name="modo_valor_parcelado" value="repetir" onchange="atualizarPreviewParcelamento()">
                                        <span>Repetir esse valor em cada parcela</span>
                                    </label>
                                </div>
                            </div>
                            <p id="preview-parcelamento-texto" class="text-[11px] text-sky-400 font-medium"></p>
                            <p class="text-[11px]" style="color: var(--color-surface-400);">
                                A 1ª parcela segue o status selecionado; as parcelas futuras (2..N) serão criadas como Pendentes.
                            </p>
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="nova_observacoes">Observações (Opcional)</label>
                        <textarea name="observacoes" id="nova_observacoes" rows="2" class="form-input"
                            placeholder="Detalhes adicionais, centro de custo ou anotações de pagamento..."></textarea>
                    </div>

                    <div class="p-3 rounded-lg border"
                        style="background: var(--color-surface-950); border-color: var(--color-surface-800);">
                        <input type="hidden" name="ja_contabilizado_dre_presente" value="1">
                        <label class="flex items-start gap-2.5 cursor-pointer text-xs text-white select-none">
                            <input type="checkbox" name="ja_contabilizado_dre" value="1"
                                id="nova_ja_contabilizado_dre"
                                onchange="window.__novaFlagDreManual = true"
                                class="form-checkbox rounded mt-0.5 shrink-0">
                            <span>
                                <strong class="block">Imposto / lançamento já apurado nas NFs de O.S. ou Contratos (não abater no DRE)</strong>
                                <span class="block text-[11px] mt-0.5" style="color: var(--color-surface-400);">
                                    Evita dupla dedução no DRE quando você lança guias (DAS/ISS) referentes a notas já contabilizadas em O.S. ou Contratos. Deixe desmarcado para contas comuns, materiais, IPTU, alvarás e taxas gerais.
                                </span>
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t"
                        style="border-color: var(--color-surface-800);">
                        <button type="button"
                            onclick="document.getElementById('modal-nova-conta').classList.add('hidden')"
                            class="btn btn-secondary">
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            Salvar Lançamento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endpermissao

    @permissao('contas_pagar.editar')
        {{-- Modal Editar Lançamento --}}
        <div id="modal-editar-conta" class="modal-backdrop hidden"
            onclick="if(event.target === this) this.classList.add('hidden')">
            <div class="modal-card" style="max-width: 42rem;">
                <div class="card-header">
                    <h3 class="text-base font-bold text-white">Editar Lançamento de Conta</h3>
                    <button type="button" onclick="document.getElementById('modal-editar-conta').classList.add('hidden')"
                        class="btn btn-ghost btn-sm p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form id="form-editar-conta" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div id="edit-aviso-grupo" class="hidden p-3 rounded-lg bg-sky-500/10 border border-sky-500/30 text-xs text-sky-400 space-y-2">
                        <strong class="block text-white" id="edit-aviso-grupo-titulo">Lançamento Parcelado / Recorrente</strong>
                        <label class="flex items-center gap-2 cursor-pointer text-white select-none">
                            <input type="checkbox" name="aplicar_grupo_pendentes" value="1" id="edit_aplicar_grupo_pendentes"
                                class="form-checkbox rounded">
                            <span>Aplicar tipo, categoria, fornecedor, meio de pagamento, valor, regra DRE e observações às demais parcelas pendentes deste grupo</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label" for="edit_tipo">Tipo *</label>
                            <select name="tipo" id="edit_tipo" class="form-select" required>
                                <option value="despesa">Despesa (Conta, Boleto, Material)</option>
                                <option value="receita">Receita (Entrada Avulsa / Reembolso)</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="edit_categoria">Categoria *</label>
                            <select name="categoria" id="edit_categoria" class="form-select" required onchange="toggleCategoriaCustom('edit')">
                                <optgroup label="Despesas (Contas, Boletos, Materiais)">
                                    @foreach ($categoriasAgrupadas['despesa'] as $chave => $rotulo)
                                        <option value="{{ $chave }}">{{ $rotulo }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Receitas Gerais">
                                    @foreach ($categoriasAgrupadas['receita'] as $chave => $rotulo)
                                        <option value="{{ $chave }}">{{ $rotulo }}</option>
                                    @endforeach
                                </optgroup>
                                <option value="__custom__">+ Outra categoria personalizada...</option>
                            </select>
                        </div>
                    </div>

                    <div id="wrapper-edit-categoria-custom" class="hidden">
                        <label class="form-label" for="edit_categoria_personalizada">Nome da Categoria Personalizada *</label>
                        <input type="text" name="categoria_personalizada" id="edit_categoria_personalizada"
                            class="form-input" placeholder="Ex: Telefonia Móvel, Frete, Licenças">
                    </div>

                    <div>
                        <label class="form-label" for="edit_descricao">Descrição *</label>
                        <input type="text" name="descricao" id="edit_descricao" class="form-input" required>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="form-label" for="edit_fornecedor">Fornecedor / Favorecido</label>
                            <input type="text" name="fornecedor_favorecido" id="edit_fornecedor" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="edit_meio_pagamento">Meio de Pagamento</label>
                            <select name="meio_pagamento_id" id="edit_meio_pagamento" class="form-select">
                                <option value="">Selecionar...</option>
                                @foreach ($meiosPagamento as $meio)
                                    <option value="{{ $meio->id }}">{{ $meio->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="edit_documento">Nº Boleto / NF / Documento</label>
                            <input type="text" name="numero_documento" id="edit_documento" class="form-input">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label" for="edit_valor">Valor (R$) *</label>
                            <input type="number" step="0.01" min="0.01" name="valor" id="edit_valor" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label" for="edit_status">Status *</label>
                            <select name="status" id="edit_status" class="form-select" required onchange="toggleDataPagamento('edit')">
                                <option value="pendente">Pendente / A Vencer</option>
                                <option value="pago">Pago / Liquidado</option>
                                <option value="cancelado">Cancelado</option>
                            </select>
                        </div>
                    </div>

                    <div id="grid-edit-datas" class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                        <div>
                            <label class="form-label whitespace-nowrap" for="edit_data_vencimento">Vencimento *</label>
                            <input type="date" name="data_vencimento" id="edit_data_vencimento" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label whitespace-nowrap" for="edit_data_competencia">Competência *</label>
                            <input type="date" name="data_competencia" id="edit_data_competencia" class="form-input" required>
                        </div>
                        <div id="wrapper-edit-data-pagamento" class="hidden">
                            <label class="form-label whitespace-nowrap" for="edit_data_pagamento">Data Pagamento</label>
                            <input type="date" name="data_pagamento" id="edit_data_pagamento" class="form-input">
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="edit_observacoes">Observações (Opcional)</label>
                        <textarea name="observacoes" id="edit_observacoes" rows="2" class="form-input"></textarea>
                    </div>

                    <div class="p-3 rounded-lg border"
                        style="background: var(--color-surface-950); border-color: var(--color-surface-800);">
                        <input type="hidden" name="ja_contabilizado_dre_presente" value="1">
                        <label class="flex items-start gap-2.5 cursor-pointer text-xs text-white select-none">
                            <input type="checkbox" name="ja_contabilizado_dre" value="1"
                                id="edit_ja_contabilizado_dre"
                                class="form-checkbox rounded mt-0.5 shrink-0">
                            <span>
                                <strong class="block">Imposto / lançamento já apurado nas NFs de O.S. ou Contratos (não abater no DRE)</strong>
                                <span class="block text-[11px] mt-0.5" style="color: var(--color-surface-400);">
                                    Mantém o título normalmente em Contas a Pagar sem abater novamente o Resultado Líquido no DRE.
                                </span>
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t"
                        style="border-color: var(--color-surface-800);">
                        <button type="button"
                            onclick="document.getElementById('modal-editar-conta').classList.add('hidden')"
                            class="btn btn-secondary">
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endpermissao

    {{-- Formulário Oculto de Ações em Massa --}}
    <form id="form-acoes-massa" action="{{ route('contas-pagar.acoes-massa') }}" method="POST" class="hidden">
        @csrf
        <input type="hidden" name="acao" id="input-acao-massa" value="">
        <div id="massa-hidden-inputs"></div>
    </form>

    <script>
        window.__novaFlagDreManual = false;

        function abrirModalNovaConta() {
            const modal = document.getElementById('modal-nova-conta');
            if (!modal) return;
            window.__novaFlagDreManual = false;
            sincronizarCategoriaPadraoNovaConta();
            toggleCategoriaCustom('nova');
            toggleDataPagamento('nova');
            toggleParcelamentoNovaConta();
            modal.classList.remove('hidden');
        }

        function sincronizarCategoriaPadraoNovaConta() {
            const tipo = document.getElementById('nova_tipo')?.value;
            const cat = document.getElementById('nova_categoria');
            if (!cat || cat.value === '__custom__') return;

            if (tipo === 'receita' && !['outras_receitas', 'reembolsos', 'rendimentos', 'venda_materiais', 'aportes'].includes(cat.value)) {
                cat.value = 'outras_receitas';
            } else if (tipo === 'despesa' && ['outras_receitas', 'reembolsos', 'rendimentos', 'venda_materiais', 'aportes'].includes(cat.value)) {
                cat.value = 'boletos';
            }
            sincronizarFlagDrePorCategoria('nova');
        }

        function sincronizarFlagDrePorCategoria(prefixo) {
            if (prefixo !== 'nova' || window.__novaFlagDreManual) return;
            const cat = document.getElementById('nova_categoria')?.value;
            const chk = document.getElementById('nova_ja_contabilizado_dre');
            if (!chk) return;
            chk.checked = cat === 'tributos_nf_faturamento';
        }

        function toggleCategoriaCustom(prefixo) {
            const select = document.getElementById(`${prefixo}_categoria`);
            const wrapper = document.getElementById(`wrapper-${prefixo}-categoria-custom`);
            const input = document.getElementById(`${prefixo}_categoria_personalizada`);
            if (!select || !wrapper || !input) return;

            const ehCustom = select.value === '__custom__';
            wrapper.classList.toggle('hidden', !ehCustom);
            input.required = ehCustom;
            if (!ehCustom) {
                input.value = '';
            }
            sincronizarFlagDrePorCategoria(prefixo);
        }

        function toggleDataPagamento(prefixo) {
            const status = document.getElementById(`${prefixo}_status`)?.value;
            const grid = document.getElementById(`grid-${prefixo}-datas`);
            const wrap = document.getElementById(`wrapper-${prefixo}-data-pagamento`);
            const elPag = document.getElementById(`${prefixo}_data_pagamento`);
            if (!wrap || !elPag) return;

            const ehPago = status === 'pago';
            wrap.classList.toggle('hidden', !ehPago);
            if (grid) {
                grid.classList.toggle('sm:grid-cols-3', ehPago);
                grid.classList.toggle('sm:grid-cols-2', !ehPago);
            }
            if (!ehPago) {
                elPag.value = '';
            } else if (!elPag.value) {
                elPag.value = '{{ now()->format('Y-m-d') }}';
            }
        }

        function toggleParcelamentoNovaConta() {
            const tipoLancamento = document.getElementById('nova_tipo_lancamento')?.value || 'unico';
            const wrapParcelas = document.getElementById('wrapper-nova-total-parcelas');
            const wrapModo = document.getElementById('wrapper-nova-modo-parcelado');
            const grupoModoValor = document.getElementById('grupo-modo-valor-parcelado');
            const inputParcelas = document.getElementById('nova_total_parcelas');

            const ativo = tipoLancamento === 'parcelado' || tipoLancamento === 'recorrente';
            wrapParcelas?.classList.toggle('hidden', !ativo);
            wrapModo?.classList.toggle('hidden', !ativo);
            if (grupoModoValor) {
                grupoModoValor.classList.toggle('hidden', tipoLancamento !== 'parcelado');
            }
            if (inputParcelas) {
                inputParcelas.required = ativo;
            }
            atualizarPreviewParcelamento();
        }

        function atualizarPreviewParcelamento() {
            const tipoLancamento = document.getElementById('nova_tipo_lancamento')?.value || 'unico';
            const elPreview = document.getElementById('preview-parcelamento-texto');
            if (!elPreview || tipoLancamento === 'unico') return;

            const qtd = Math.max(2, parseInt(document.getElementById('nova_total_parcelas')?.value || '2', 10) || 2);
            const valor = parseFloat(document.getElementById('nova_valor')?.value || '0') || 0;
            const modoDividir = document.querySelector('input[name="modo_valor_parcelado"]:checked')?.value === 'dividir';

            const fmt = (v) => v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            if (tipoLancamento === 'recorrente' || !modoDividir) {
                elPreview.textContent = `Serão gerados ${qtd} lançamentos mensais de R$ ${fmt(valor)} (total acumulado: R$ ${fmt(valor * qtd)}).`;
            } else {
                const porParcela = valor / qtd;
                elPreview.textContent = `Serão geradas ${qtd} parcelas mensais de ~R$ ${fmt(porParcela)} (soma exata: R$ ${fmt(valor)}).`;
            }
        }

        function atualizarBarraAcoesMassa() {
            const checkboxes = document.querySelectorAll('.checkbox-conta');
            const checked = document.querySelectorAll('.checkbox-conta:checked');
            const barra = document.getElementById('barra-acoes-massa');
            const contador = document.getElementById('contador-selecionados');
            const texto = document.getElementById('texto-selecionados');
            const checkTodos = document.getElementById('check-todas-contas');

            const totalChecked = checked.length;

            if (barra && contador && texto) {
                if (totalChecked > 0) {
                    barra.classList.remove('hidden');
                    contador.textContent = totalChecked;
                    texto.textContent = totalChecked === 1 ? 'lançamento selecionado' : 'lançamentos selecionados';
                } else {
                    barra.classList.add('hidden');
                }
            }

            if (checkTodos && checkboxes.length > 0) {
                checkTodos.checked = totalChecked === checkboxes.length;
                checkTodos.indeterminate = totalChecked > 0 && totalChecked < checkboxes.length;
            }

            checkboxes.forEach(cb => {
                const tr = cb.closest('tr');
                if (tr) {
                    tr.style.backgroundColor = cb.checked ? 'rgba(20, 112, 245, 0.08)' : '';
                }
            });
        }

        document.getElementById('check-todas-contas')?.addEventListener('change', function() {
            const checked = this.checked;
            document.querySelectorAll('.checkbox-conta').forEach(cb => {
                cb.checked = checked;
            });
            atualizarBarraAcoesMassa();
        });

        function desmarcarTodasContas() {
            const checkTodos = document.getElementById('check-todas-contas');
            if (checkTodos) {
                checkTodos.checked = false;
                checkTodos.indeterminate = false;
            }
            document.querySelectorAll('.checkbox-conta').forEach(cb => {
                cb.checked = false;
            });
            atualizarBarraAcoesMassa();
        }

        function executarAcaoEmMassa(acao) {
            const checked = document.querySelectorAll('.checkbox-conta:checked');
            if (checked.length === 0) {
                alert('Nenhum lançamento foi selecionado.');
                return;
            }

            const nomesAcao = {
                'liquidar': 'marcar como Pago(s)',
                'reabrir': 'reabrir como Pendente(s)',
                'excluir': 'excluir permanentemente'
            };

            const nome = nomesAcao[acao] || acao;
            if (!confirm(`Deseja realmente ${nome} ${checked.length} lançamento(s) selecionado(s)?`)) {
                return;
            }

            const form = document.getElementById('form-acoes-massa');
            const inputAcao = document.getElementById('input-acao-massa');
            const container = document.getElementById('massa-hidden-inputs');
            if (!form || !inputAcao || !container) return;

            inputAcao.value = acao;
            container.innerHTML = '';

            checked.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });

            form.submit();
        }

        function abrirModalEditarConta(dados) {
            const modal = document.getElementById('modal-editar-conta');
            const form = document.getElementById('form-editar-conta');
            if (!modal || !form) return;

            form.action = dados.action;

            document.getElementById('edit_tipo').value = dados.tipo || 'despesa';
            document.getElementById('edit_descricao').value = dados.descricao || '';
            document.getElementById('edit_fornecedor').value = dados.fornecedor_favorecido || '';
            document.getElementById('edit_meio_pagamento').value = dados.meio_pagamento_id || '';
            document.getElementById('edit_documento').value = dados.numero_documento || '';
            document.getElementById('edit_valor').value = dados.valor || '0.00';
            document.getElementById('edit_status').value = dados.status || 'pendente';
            document.getElementById('edit_data_competencia').value = dados.data_competencia || '';
            document.getElementById('edit_data_vencimento').value = dados.data_vencimento || '';
            document.getElementById('edit_data_pagamento').value = dados.data_pagamento || '';
            document.getElementById('edit_observacoes').value = dados.observacoes || '';
            const chkDreEdit = document.getElementById('edit_ja_contabilizado_dre');
            if (chkDreEdit) chkDreEdit.checked = Boolean(dados.ja_contabilizado_dre);

            const elSelectCat = document.getElementById('edit_categoria');
            const elCatCustom = document.getElementById('edit_categoria_personalizada');
            const opcoesConhecidas = Array.from(elSelectCat.options).map(o => o.value);
            if (dados.categoria && opcoesConhecidas.includes(dados.categoria)) {
                elSelectCat.value = dados.categoria;
                elCatCustom.value = '';
            } else if (dados.categoria) {
                elSelectCat.value = '__custom__';
                elCatCustom.value = dados.categoria;
            }
            toggleCategoriaCustom('edit');

            const avisoGrupo = document.getElementById('edit-aviso-grupo');
            const avisoTitulo = document.getElementById('edit-aviso-grupo-titulo');
            const chkGrupo = document.getElementById('edit_aplicar_grupo_pendentes');
            if (chkGrupo) chkGrupo.checked = false;

            if (dados.grupo_recorrencia_id && avisoGrupo) {
                avisoGrupo.classList.remove('hidden');
                const tipoLabel = dados.tipo_lancamento === 'recorrente' ? 'Recorrente' : 'Parcelado';
                avisoTitulo.textContent = `Lançamento ${tipoLabel} (${dados.parcela_atual || 1}/${dados.total_parcelas || 1})`;
            } else if (avisoGrupo) {
                avisoGrupo.classList.add('hidden');
            }

            toggleDataPagamento('edit');
            modal.classList.remove('hidden');
        }
    </script>
@endsection
