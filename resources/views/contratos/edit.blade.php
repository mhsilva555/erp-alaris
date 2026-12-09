@extends('layouts.app')

@section('title', "Editar Contrato {$contrato->numero}")

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        {{-- Header --}}
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('contratos.show', $contrato) }}" class="text-xs font-semibold text-primary-400 hover:underline flex items-center gap-1 mb-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Voltar para Detalhes do Contrato
                </a>
                <h1 class="text-xl font-bold text-white">Editar Contrato: {{ $contrato->numero }}</h1>
                <p class="text-xs" style="color: var(--color-surface-400);">Atualize condições, periodicidade, vigência ou serviços contratados.</p>
            </div>
            <span class="badge {{ $contrato->statusBadge() }}">
                {{ $contrato->statusLabel() }}
            </span>
        </div>

        @if ($contrato->status === \App\Models\Contrato::STATUS_ATIVO)
            <div class="alert alert-info !items-start gap-3 rounded-xl p-4 shadow-xs">
                <div class="w-8 h-8 rounded-lg shrink-0 flex items-center justify-center mt-0.5"
                    style="background: rgba(35, 180, 235, 0.15); color: var(--color-primary-500);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="text-xs space-y-1">
                    <span class="font-bold text-sm block tracking-tight" style="color: var(--color-ink-900);">
                        Contrato em Vigência Ativa
                    </span>
                    <p class="leading-relaxed" style="color: var(--color-ink-700);">
                        Alterações na periodicidade ou datas de vigência recalcularão automaticamente os agendamentos futuros não executados.
                        <strong class="font-semibold" style="color: var(--color-ink-900);">Ordens de serviço já concluídas ou em andamento são estritamente preservadas.</strong>
                    </p>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-lg bg-red-950/40 border border-red-800 text-red-200 text-sm">
                <p class="font-bold mb-1">Por favor, corrija os erros abaixo:</p>
                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('contratos.update', $contrato) }}" id="form-contrato" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- 1. Identificação & Cliente --}}
            <div class="card p-6 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-white" style="color: var(--color-primary-400);">
                    1. Identificação do Contrato & Cliente
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label" for="numero">Número / Código do Contrato *</label>
                        <input type="text" id="numero" name="numero" value="{{ old('numero', $contrato->numero) }}" required
                            class="form-input  font-bold" placeholder="Ex: CTR-2026-0001">
                    </div>

                    <div>
                        <label class="form-label" for="status">Situação / Status *</label>
                        <select id="status" name="status" class="form-select" required>
                            <option value="proposta" {{ old('status', $contrato->status) === 'proposta' ? 'selected' : '' }}>
                                Proposta Comercial (Aguardando Aprovação)
                            </option>
                            <option value="ativo" {{ old('status', $contrato->status) === 'ativo' ? 'selected' : '' }}>
                                Contrato Ativo (Gera agendamentos na agenda)
                            </option>
                            <option value="rascunho" {{ old('status', $contrato->status) === 'rascunho' ? 'selected' : '' }}>
                                Rascunho Interno
                            </option>
                            @if ($contrato->status === 'suspenso')
                                <option value="suspenso" selected>Suspenso</option>
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="cliente_id">Cliente Vinculado *</label>
                        <select id="cliente_id" name="cliente_id" class="form-select" required>
                            @foreach ($clientes as $cli)
                                <option value="{{ $cli->id }}"
                                    {{ old('cliente_id', $contrato->cliente_id) == $cli->id ? 'selected' : '' }}>
                                    {{ $cli->nome }} {{ $cli->documento ? "({$cli->documento})" : '' }} • {{ $cli->cidade_estado }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="unidade_id">Unidade Emitente (Matriz / Filial)</label>
                        <select id="unidade_id" name="unidade_id" class="form-select">
                            @if (isset($unidades) && $unidades->isNotEmpty())
                                @foreach ($unidades as $unid)
                                    <option value="{{ $unid->id }}"
                                        {{ old('unidade_id', $contrato->unidade_id) == $unid->id ? 'selected' : '' }}>
                                        {{ $unid->nome }} ({{ $unid->ehMatriz() ? 'Matriz' : 'Filial' }} • CNPJ: {{ $unid->cnpj_formatado }})
                                    </option>
                                @endforeach
                            @else
                                <option value="">Sede Padrão (Configurações Gerais)</option>
                            @endif
                        </select>
                        <span class="form-hint">Define o cabeçalho e rodapé do PDF</span>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="form-label" for="titulo">Título / Objeto Resumido</label>
                        <input type="text" id="titulo" name="titulo" value="{{ old('titulo', $contrato->titulo) }}"
                            class="form-input" placeholder="Ex: Controle Integrado de Pragas - Unidade Fabril">
                    </div>
                </div>
            </div>

            {{-- 2. Vigência & Periodicidade de Atendimento --}}
            <div class="card p-6 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-white" style="color: var(--color-primary-400);">
                    2. Vigência & Frequência dos Atendimentos
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label" for="tipo_vigencia">Tipo de Vigência *</label>
                        <select id="tipo_vigencia" name="tipo_vigencia" class="form-select" required onchange="toggleVigencia()">
                            <option value="indeterminado" {{ old('tipo_vigencia', $contrato->tipo_vigencia) === 'indeterminado' ? 'selected' : '' }}>
                                Prazo Indeterminado (Abastecimento contínuo a cada 90 dias)
                            </option>
                            <option value="determinado" {{ old('tipo_vigencia', $contrato->tipo_vigencia) === 'determinado' ? 'selected' : '' }}>
                                Prazo Determinado (Com data de término)
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="data_inicio">Data de Início da Vigência *</label>
                        <input type="date" id="data_inicio" name="data_inicio" value="{{ old('data_inicio', $contrato->data_inicio->format('Y-m-d')) }}" required
                            class="form-input" onchange="atualizarPreviewRecebimento()">
                    </div>

                    <div id="wrapper-data-fim" class="{{ old('tipo_vigencia', $contrato->tipo_vigencia) === 'determinado' ? '' : 'hidden' }}">
                        <label class="form-label" for="data_fim">Data de Término da Vigência *</label>
                        <input type="date" id="data_fim" name="data_fim" value="{{ old('data_fim', $contrato->data_fim?->format('Y-m-d')) }}"
                            class="form-input" onchange="atualizarPreviewRecebimento()">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-2 pt-1">
                        <input type="checkbox" id="permite_renovacao" name="permite_renovacao" value="1"
                            {{ old('permite_renovacao', $contrato->permite_renovacao) ? 'checked' : '' }} class="form-checkbox rounded">
                        <label for="permite_renovacao" class="text-xs text-white cursor-pointer select-none">
                            Permite renovação automática ao término do prazo
                        </label>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3 border-t pt-4" style="border-color: var(--color-surface-800);"></div>

                    <div>
                        <label class="form-label" for="periodicidade">Periodicidade de Atendimento *</label>
                        <select id="periodicidade" name="periodicidade" class="form-select" required onchange="togglePeriodicidadeConfig(); recalcularTotais(); atualizarRegraRecebimentoUI();">
                            @foreach (\App\Models\Contrato::PERIODICIDADES as $key => $label)
                                <option value="{{ $key }}" {{ old('periodicidade', $contrato->periodicidade) === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="wrapper-dia-preferencial">
                        <label class="form-label" for="dia_preferencial">Dia Preferencial do Mês (1 a 31)</label>
                        <input type="number" id="dia_preferencial" name="dia_preferencial" min="1" max="31"
                            value="{{ old('dia_preferencial', $contrato->dia_preferencial) }}" class="form-input" oninput="atualizarPreviewRecebimento()">
                        <span class="form-hint">Para meses com menos dias, ajusta automaticamente para o último dia do mês.</span>
                    </div>

                    <div id="wrapper-dia-semana" class="hidden">
                        <label class="form-label" for="dia_semana">Dia da Semana Fixo</label>
                        <select id="dia_semana" name="dia_semana" class="form-select">
                            @foreach (\App\Models\Contrato::DIAS_SEMANA as $k => $d)
                                <option value="{{ $k }}" {{ old('dia_semana', $contrato->dia_semana ?? 1) == $k ? 'selected' : '' }}>
                                    {{ $d }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="wrapper-intervalo-dias" class="hidden">
                        <label class="form-label" for="periodicidade_dias">Intervalo em Dias *</label>
                        <input type="number" id="periodicidade_dias" name="periodicidade_dias" min="1"
                            value="{{ old('periodicidade_dias', $contrato->periodicidade_dias ?? 30) }}" class="form-input" placeholder="Ex: 45"
                            oninput="sincronizarCicloComodatos()">
                    </div>

                    <div>
                        <label class="form-label" for="tipo_servico">Linha de Serviço Principal *</label>
                        <select id="tipo_servico" name="tipo_servico" class="form-select" required>
                            @foreach (\App\Models\Visita::TIPOS_SERVICO as $key => $label)
                                <option value="{{ $key }}" {{ old('tipo_servico', $contrato->tipo_servico) === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- 3. Serviços Contratados (Itens) --}}
            <div class="card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-white" style="color: var(--color-primary-400);">
                            3. Serviços Contratados
                        </h3>
                        <p class="text-xs" style="color: var(--color-surface-400);">Serviços e coberturas técnicas acordadas neste contrato.</p>
                    </div>
                    <button type="button" onclick="adicionarLinhaItem()" class="btn btn-secondary btn-sm">
                        + Adicionar Serviço
                    </button>
                </div>

                <div class="table-container">
                    <table class="data-table" id="tabela-itens">
                        <thead>
                            <tr>
                                <th style="width: 45%;">Descrição do Serviço</th>
                                <th style="width: 20%;">Tipo</th>
                                <th style="width: 15%;">Qtd</th>
                                <th style="width: 15%;">Valor Unit. (R$)</th>
                                <th style="width: 5%;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbody-itens">
                            @forelse($contrato->itens as $idx => $item)
                                <tr class="item-row" data-index="{{ $idx }}">
                                    <td>
                                        <input type="text" name="itens[{{ $idx }}][descricao]" required class="form-input text-xs"
                                            value="{{ old("itens.{$idx}.descricao", $item->descricao) }}">
                                    </td>
                                    <td>
                                        <select name="itens[{{ $idx }}][tipo_servico]" class="form-select text-xs">
                                            <option value="controle_pragas" {{ old("itens.{$idx}.tipo_servico", $item->tipo_servico) === 'controle_pragas' ? 'selected' : '' }}>Controle de Pragas</option>
                                            <option value="limpeza" {{ old("itens.{$idx}.tipo_servico", $item->tipo_servico) === 'limpeza' ? 'selected' : '' }}>Higienização e Limpeza</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" name="itens[{{ $idx }}][quantidade]" required
                                            class="form-input text-xs item-qtd" value="{{ old("itens.{$idx}.quantidade", number_format($item->quantidade, 2, '.', '')) }}"
                                            oninput="recalcularTotais()">
                                    </td>
                                    <td>
                                        <input type="text" name="itens[{{ $idx }}][valor_unitario]" required
                                            class="form-input text-xs item-vlr " value="{{ old("itens.{$idx}.valor_unitario", number_format($item->valor_unitario, 2, ',', '.')) }}"
                                            oninput="recalcularTotais()">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" onclick="removerLinhaItem(this)" class="btn btn-danger-soft btn-sm p-1" title="Remover item">
                                            &times;
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr class="item-row" data-index="0">
                                    <td>
                                        <input type="text" name="itens[0][descricao]" required class="form-input text-xs"
                                            value="Controle Integrado de Pragas">
                                    </td>
                                    <td>
                                        <select name="itens[0][tipo_servico]" class="form-select text-xs">
                                            <option value="controle_pragas">Controle de Pragas</option>
                                            <option value="limpeza">Higienização e Limpeza</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" name="itens[0][quantidade]" required
                                            class="form-input text-xs item-qtd" value="1.00" oninput="recalcularTotais()">
                                    </td>
                                    <td>
                                        <input type="text" name="itens[0][valor_unitario]" required
                                            class="form-input text-xs item-vlr " value="0,00" oninput="recalcularTotais()">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" onclick="removerLinhaItem(this)" class="btn btn-danger-soft btn-sm p-1" title="Remover item">
                                            &times;
                                        </button>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 4. Insumos Químicos & Defensivos Previstos (Opcional) --}}
            <div class="card p-6 space-y-4">
                <input type="hidden" name="produtos_presente" value="1">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-white flex items-center gap-1.5" style="color: var(--color-primary-400);">
                            4. Insumos Químicos & Defensivos Previstos (Opcional)
                        </h3>
                        <p class="text-xs" style="color: var(--color-surface-400);">
                            Adicione os defensivos e informe as doses estimadas por atendimento (em mL, gramas ou unidades). O sistema calcula a previsão de custo por visita e carrega estes insumos automaticamente ao emitir as Ordens de Serviço deste contrato.
                        </p>
                    </div>
                    <button type="button" onclick="adicionarLinhaProdutoContrato()" class="btn btn-secondary btn-sm shrink-0 self-start sm:self-auto">
                        + Adicionar Insumo Previsto
                    </button>
                </div>

                @error('produtos')
                    <div class="p-3 rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center gap-2 animate-fadeIn">
                        <svg class="w-4 h-4 shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span class="font-medium">{{ $message }}</span>
                    </div>
                @enderror

                <div id="contrato-produtos-container" class="space-y-3">
                    {{-- Linhas dinâmicas de insumos --}}
                </div>

                <div id="empty-contrato-produtos" class="text-center py-4 rounded-lg border border-dashed" style="border-color: var(--color-surface-800); color: var(--color-surface-400);">
                    <span class="text-xs">Nenhum insumo químico previsto cadastrado. Clique em <strong>"+ Adicionar Insumo Previsto"</strong> caso deseje definir previamente os defensivos e doses estimadas para cada visita deste contrato.</span>
                </div>
            </div>

            {{-- 5. Equipamentos em Comodato Inclusos (Opcional) --}}
            <div class="card p-6 space-y-4">
                <input type="hidden" name="comodatos_presente" value="1">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-white flex items-center gap-1.5" style="color: var(--color-primary-400);">
                            5. Equipamentos em Comodato Inclusos (Opcional)
                        </h3>
                        <p class="text-xs" style="color: var(--color-surface-400);">
                            Gerencie os porta-iscas e armadilhas vinculados a este contrato. A data de instalação e o ciclo de reposição acompanham automaticamente a <strong>vigência e periodicidade do contrato</strong>.
                        </p>
                    </div>
                    <button type="button" onclick="adicionarLinhaComodato()" class="btn btn-secondary btn-sm shrink-0 self-start sm:self-auto">
                        + Adicionar Equipamento em Comodato
                    </button>
                </div>

                <div class="table-container" id="wrapper-tabela-comodatos" style="display: none;">
                    <table class="data-table" id="tabela-comodatos">
                        <thead>
                            <tr>
                                <th style="width: 30%;">Equipamento do Catálogo</th>
                                <th style="width: 12%;">Qtd (un)</th>
                                <th style="width: 24%;">Insumo de Reposição</th>
                                <th style="width: 14%;">Ciclo de Reposição</th>
                                <th style="width: 16%;">Local / Obs</th>
                                <th style="width: 4%;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbody-comodatos">
                        </tbody>
                    </table>
                </div>

                <div id="empty-comodatos" class="text-center py-4 rounded-lg border border-dashed" style="border-color: var(--color-surface-800); color: var(--color-surface-400);">
                    <span class="text-xs">Nenhum equipamento em comodato incluído nesta proposta/contrato. Clique em <strong>"+ Adicionar Equipamento em Comodato"</strong> caso haja cessão de dispositivos.</span>
                </div>
            </div>

            {{-- 6. Condições Comerciais & Faturamento --}}
            <div class="card p-6 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-white" style="color: var(--color-primary-400);">
                    6. Condições Comerciais & Fechamento
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="form-label" for="modelo_cobranca">Modelo de Cobrança *</label>
                        <select id="modelo_cobranca" name="modelo_cobranca" class="form-select" required onchange="atualizarHintModeloCobranca()">
                            @foreach (\App\Models\Contrato::MODELOS_COBRANCA as $k => $l)
                                <option value="{{ $k }}" {{ old('modelo_cobranca', $contrato->modelo_cobranca) === $k ? 'selected' : '' }}>
                                    {{ $l }}
                                </option>
                            @endforeach
                        </select>
                        <span id="hint-modelo-cobranca" class="form-hint"></span>
                    </div>

                    <div>
                        <label class="form-label" for="meio_pagamento_id">Meio de Pagamento</label>
                        <select id="meio_pagamento_id" name="meio_pagamento_id" class="form-select">
                            <option value="">Selecione o meio de pagamento...</option>
                            @foreach ($meiosPagamento as $meio)
                                <option value="{{ $meio->id }}" {{ old('meio_pagamento_id', $contrato->meio_pagamento_id) == $meio->id ? 'selected' : '' }}>
                                    {{ $meio->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="condicoes_pagamento">Condições de Pagamento</label>
                        <input type="text" id="condicoes_pagamento" name="condicoes_pagamento" value="{{ old('condicoes_pagamento', $contrato->condicoes_pagamento) }}"
                            class="form-input" placeholder="Ex: Boleto 15 dias, PIX no ato">
                    </div>

                    <div>
                        <label class="form-label" for="desconto">Desconto Comercial (R$)</label>
                        <input type="text" id="desconto" name="desconto" value="{{ old('desconto', number_format($contrato->desconto, 2, ',', '.')) }}"
                            class="form-input " placeholder="0,00" oninput="recalcularTotais()">
                    </div>

                    {{-- Tributação e Nota Fiscal do Contrato (Preço Fechado) --}}
                    <div class="sm:col-span-2 lg:col-span-2 p-4 rounded-xl space-y-3" style="background: var(--color-surface-950); border: 1px solid var(--color-surface-800);">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="exige_nota_fiscal" name="exige_nota_fiscal" value="1"
                                {{ old('exige_nota_fiscal', $contrato->exige_nota_fiscal) ? 'checked' : '' }} onchange="toggleNotaFiscal()"
                                class="form-checkbox rounded">
                            <span class="text-xs font-bold uppercase tracking-wider text-white">Exige Nota Fiscal (NFS-e)?</span>
                        </label>
                        <div id="wrapper-aliquota-imposto" class="space-y-1">
                            <label class="form-label text-[11px] mb-0" for="percentual_imposto">Alíquota da Nota Fiscal (%)</label>
                            <input type="number" step="0.01" min="0" max="100" id="percentual_imposto" name="percentual_imposto"
                                value="{{ old('percentual_imposto', $contrato->percentual_imposto > 0 ? $contrato->percentual_imposto : ($aliquotaPadrao ?? 14.00)) }}" class="form-input  text-xs"
                                oninput="recalcularTotais()">
                            <span class="text-[10px] text-slate-400 block">O imposto incide diretamente sobre o valor do contrato e não nas O.S. avulsas.</span>
                        </div>
                    </div>

                    {{-- Previsão de Custos por Atendimento (Linha de Base Operacional) --}}
                    <div class="sm:col-span-2 lg:col-span-2 p-4 rounded-xl space-y-3" style="background: var(--color-surface-950); border: 1px solid var(--color-surface-800);">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-white block">Previsão de Custos por Visita</span>
                            <span id="badge-custo-insumos" class="text-[11px] text-emerald-400 font-medium">Insumos: R$ 0,00</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="form-label text-[11px] mb-0" for="custo_diaria_padrao">Diária Técnico (R$)</label>
                                <input type="text" id="custo_diaria_padrao" name="custo_diaria_padrao"
                                    value="{{ old('custo_diaria_padrao', $contrato->custo_diaria_padrao !== null ? number_format($contrato->custo_diaria_padrao, 2, ',', '.') : number_format($diariaPadrao ?? 50.00, 2, ',', '.')) }}"
                                    class="form-input  text-xs" placeholder="50,00" oninput="recalcularTotais()">
                            </div>
                            <div>
                                <label class="form-label text-[11px] mb-0" for="custo_deslocamento_padrao">Deslocamento (R$)</label>
                                <input type="text" id="custo_deslocamento_padrao" name="custo_deslocamento_padrao"
                                    value="{{ old('custo_deslocamento_padrao', number_format($contrato->custo_deslocamento_padrao ?? 0, 2, ',', '.')) }}"
                                    class="form-input  text-xs" placeholder="0,00" oninput="recalcularTotais()">
                            </div>
                        </div>
                        <span class="text-[10px] text-slate-400 block">Valores pré-carregados automaticamente ao emitir O.S. deste contrato.</span>
                    </div>

                    @include('contratos._regra_recebimento', ['contrato' => $contrato, 'temReceitaAutomaticaPaga' => $temReceitaAutomaticaPaga ?? false])

                    {{-- Cronograma de Parcelas (Exibido apenas quando modelo_cobranca === 'parcelado') --}}
                    <div id="wrapper-parcelamento" class="sm:col-span-2 lg:col-span-4 p-4 rounded-xl space-y-4 hidden" style="background: var(--color-surface-950); border: 1px solid var(--color-surface-800);">
                        <input type="hidden" name="parcelas_presente" value="1">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-white" style="color: var(--color-primary-400);">
                                    Cronograma de Parcelas (Flexível)
                                </h4>
                                <p class="text-[11px]" style="color: var(--color-surface-400);">
                                    Defina datas e valores livremente — inclusive múltiplas parcelas no mesmo mês. Parcelas já pagas no Caixa ficam protegidas.
                                </p>
                            </div>
                            <button type="button" onclick="adicionarLinhaParcela()" class="btn btn-secondary btn-sm text-xs shrink-0 self-start sm:self-auto">
                                + Adicionar Parcela
                            </button>
                        </div>

                        {{-- Gerador Rápido de Parcelas --}}
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end p-3 rounded-lg" style="background: var(--color-surface-900); border: 1px solid var(--color-surface-800);">
                            <div>
                                <label class="form-label text-[11px] mb-1" for="gerador_qtd_parcelas">Qtd. Parcelas</label>
                                <input type="number" id="gerador_qtd_parcelas" min="1" max="60" value="3" class="form-input text-xs">
                            </div>
                            <div>
                                <label class="form-label text-[11px] mb-1" for="gerador_primeira_data">1º Vencimento</label>
                                <input type="date" id="gerador_primeira_data" value="{{ old('data_inicio', $contrato->data_inicio->toDateString()) }}" class="form-input text-xs">
                            </div>
                            <div>
                                <label class="form-label text-[11px] mb-1" for="gerador_intervalo_dias">Intervalo</label>
                                <select id="gerador_intervalo_dias" class="form-select text-xs">
                                    <option value="mensal" selected>Mensal (mesmo dia)</option>
                                    <option value="15">A cada 15 dias (Quinzenal)</option>
                                    <option value="7">A cada 7 dias (Semanal)</option>
                                    <option value="30">A cada 30 dias</option>
                                </select>
                            </div>
                            <div>
                                <button type="button" onclick="gerarParcelasAutomaticas()" class="btn btn-primary btn-sm w-full text-xs">
                                    Gerar Parcelas
                                </button>
                            </div>
                        </div>

                        @error('parcelas')
                            <div class="p-3 rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-medium">
                                {{ $message }}
                            </div>
                        @enderror

                        <div class="table-container" id="wrapper-tabela-parcelas" style="display: none;">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th style="width: 8%;">#</th>
                                        <th style="width: 26%;">Data de Vencimento *</th>
                                        <th style="width: 22%;">Valor (R$) *</th>
                                        <th style="width: 26%;">Descrição (Opcional)</th>
                                        <th style="width: 10%;" class="text-center">Status</th>
                                        <th style="width: 8%;" class="text-right">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-parcelas"></tbody>
                            </table>
                        </div>

                        <div id="empty-parcelas" class="text-center py-4 rounded-lg border border-dashed" style="border-color: var(--color-surface-800); color: var(--color-surface-400);">
                            <span class="text-xs">Nenhuma parcela definida. Use <strong>"Gerar Parcelas"</strong> ou clique em <strong>"+ Adicionar Parcela"</strong>.</span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t text-xs" style="border-color: var(--color-surface-800);">
                            <div style="color: var(--color-surface-300);">
                                Soma das Parcelas: <strong id="resumo-soma-parcelas" class="text-white">R$ 0,00</strong>
                                <span class="mx-1.5" style="color: var(--color-surface-600);">•</span>
                                Total do Contrato: <strong id="resumo-total-contrato-parcelas" class="text-white">R$ 0,00</strong>
                            </div>
                            <span id="badge-status-parcelas" class="badge badge-neutral text-[11px]">Aguardando parcelas</span>
                        </div>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4 p-4 rounded-xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-center sm:text-left" style="background: var(--color-surface-950); border: 1px solid var(--color-surface-800);">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider block" style="color: var(--color-surface-400);">Valor Fechado do Contrato</span>
                            <div class="text-xl  font-bold text-white" id="display-total">
                                R$ {{ number_format($contrato->valor_total, 2, ',', '.') }}
                            </div>
                            <span class="text-[11px] text-slate-400">Total bruto faturado</span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider block" style="color: var(--color-surface-400);">Impostos Retidos (NF)</span>
                            <div class="text-xl font-bold text-amber-500 dark:text-amber-300" id="display-imposto">
                                R$ {{ number_format($contrato->valorImposto(), 2, ',', '.') }}
                            </div>
                            <span class="text-[11px] text-slate-400" id="display-imposto-hint">Alíquota: 14%</span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider block" style="color: var(--color-surface-400);">Custos Operacionais Previstos</span>
                            <div class="text-xl  font-bold text-rose-400" id="display-custos-previstos">
                                R$ {{ number_format($contrato->custoOperacionalPrevisto(), 2, ',', '.') }}
                            </div>
                            <span class="text-[11px] text-slate-400" id="display-custos-hint">Diária + Deslocamento</span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider block" style="color: var(--color-surface-400);">Lucro Líquido Previsto</span>
                            <div class="text-xl  font-bold text-emerald-400" id="display-lucro-liquido">
                                R$ {{ number_format($contrato->lucroLiquidoPrevisto(), 2, ',', '.') }}
                            </div>
                            <span class="text-[11px] font-semibold text-emerald-400" id="display-margem-hint">Margem: {{ number_format($contrato->margemLiquidaPrevista(), 1, ',', '.') }}%</span>
                        </div>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4">
                        <label class="form-label" for="observacoes_comerciais">Observações Comerciais & Faturamento</label>
                        <textarea id="observacoes_comerciais" name="observacoes_comerciais" rows="2" class="form-input">{{ old('observacoes_comerciais', $contrato->observacoes_comerciais) }}</textarea>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4">
                        <label class="form-label" for="descricao">Descrição Completa / Cláusulas Adicionais</label>
                        <textarea id="descricao" name="descricao" rows="2" class="form-input">{{ old('descricao', $contrato->descricao) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Barra de Submissão --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('contratos.show', $contrato) }}" class="btn btn-secondary">
                    Cancelar
                </a>
                <button type="submit" class="btn btn-primary px-6">
                    Salvar Alterações
                </button>
            </div>
        </form>
    </div>

    <script>
        function toggleVigencia() {
            const tipo = document.getElementById('tipo_vigencia').value;
            const wrapper = document.getElementById('wrapper-data-fim');
            const input = document.getElementById('data_fim');
            if (tipo === 'determinado') {
                wrapper.classList.remove('hidden');
                input.required = true;
            } else {
                wrapper.classList.add('hidden');
                input.required = false;
            }
            if (typeof atualizarPreviewRecebimento === 'function') {
                atualizarPreviewRecebimento();
            }
        }

        function togglePeriodicidadeConfig() {
            const p = document.getElementById('periodicidade').value;
            const wDiaPref = document.getElementById('wrapper-dia-preferencial');
            const wDiaSem = document.getElementById('wrapper-dia-semana');
            const wIntervalo = document.getElementById('wrapper-intervalo-dias');

            wDiaPref.classList.add('hidden');
            wDiaSem.classList.add('hidden');
            wIntervalo.classList.add('hidden');

            if (p === 'semanal') {
                wDiaSem.classList.remove('hidden');
            } else if (p === 'personalizado') {
                wIntervalo.classList.remove('hidden');
            } else if (['mensal', 'bimestral', 'trimestral', 'semestral', 'anual'].includes(p)) {
                wDiaPref.classList.remove('hidden');
            }

            sincronizarCicloComodatos();
        }

        function obterCicloContrato() {
            const p = document.getElementById('periodicidade')?.value || 'mensal';
            const diasCustom = parseInt(document.getElementById('periodicidade_dias')?.value || '30', 10) || 30;
            const mapaDias = {
                semanal: 7,
                quinzenal: 15,
                mensal: 30,
                bimestral: 60,
                trimestral: 90,
                semestral: 180,
                anual: 365,
                atendimento_unico: 30,
                personalizado: diasCustom
            };
            const mapaLabels = {
                semanal: 'Semanal (7 dias)',
                quinzenal: 'Quinzenal (15 dias)',
                mensal: 'Mensal (30 dias)',
                bimestral: 'Bimestral (60 dias)',
                trimestral: 'Trimestral (90 dias)',
                semestral: 'Semestral (180 dias)',
                anual: 'Anual (365 dias)',
                atendimento_unico: 'Atendimento Único',
                personalizado: `A cada ${diasCustom} dias`
            };
            return {
                dias: mapaDias[p] || 30,
                label: mapaLabels[p] || 'Segue contrato'
            };
        }

        function sincronizarCicloComodatos() {
            const ciclo = obterCicloContrato();
            document.querySelectorAll('#tbody-comodatos .comodato-row').forEach(row => {
                const inputDias = row.querySelector('.comodato-periodicidade-input');
                const badgeLabel = row.querySelector('.comodato-periodicidade-label');
                if (inputDias) inputDias.value = ciclo.dias;
                if (badgeLabel) badgeLabel.textContent = ciclo.label;
            });
        }

        let itemIndex = {{ $contrato->itens->count() ?: 1 }};
        function adicionarLinhaItem() {
            const tbody = document.getElementById('tbody-itens');
            const tr = document.createElement('tr');
            tr.className = 'item-row animate-fadeIn';
            tr.dataset.index = itemIndex;
            tr.innerHTML = `
                <td>
                    <input type="text" name="itens[${itemIndex}][descricao]" required class="form-input text-xs"
                        placeholder="Ex: Reforço mensal de baratas e roedores">
                </td>
                <td>
                    <select name="itens[${itemIndex}][tipo_servico]" class="form-select text-xs">
                        <option value="controle_pragas">Controle de Pragas</option>
                        <option value="limpeza">Higienização e Limpeza</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="0.01" min="0.01" name="itens[${itemIndex}][quantidade]" required
                        class="form-input text-xs item-qtd" value="1.00" oninput="recalcularTotais()">
                </td>
                <td>
                    <input type="text" name="itens[${itemIndex}][valor_unitario]" required
                        class="form-input text-xs item-vlr " value="0,00" oninput="recalcularTotais()">
                </td>
                <td class="text-center">
                    <button type="button" onclick="removerLinhaItem(this)" class="btn btn-danger-soft btn-sm p-1" title="Remover item">
                        &times;
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
            itemIndex++;
            recalcularTotais();
        }

        function removerLinhaItem(btn) {
            const rows = document.querySelectorAll('#tbody-itens .item-row');
            if (rows.length <= 1) {
                alert('O contrato deve conter pelo menos um serviço.');
                return;
            }
            btn.closest('tr').remove();
            recalcularTotais();
        }

        const catalogoEquipamentos = @json(($equipamentos ?? collect())->map(fn($e) => [
            'id' => $e->id,
            'label' => $e->nome . ($e->modelo ? ' (' . $e->modelo . ')' : '') . ' — Disp: ' . $e->quantidade_disponivel . ' un',
        ])->values());

        const catalogoProdutos = @json(($produtos ?? collect())->map(fn($p) => [
            'id' => $p->id,
            'label' => $p->nome,
        ])->values());

        window.__produtosMetadata = {
            @foreach ($produtos as $p)
                {{ $p->id }}: {
                    unidade_aplicacao: '{{ $p->unidade_aplicacao ?? 'mL' }}',
                    unidade_armazenamento: '{{ $p->unidade_armazenamento ?? $p->unidade }}',
                    fator: {{ (float) $p->fator_conversao }},
                    preco: {{ (float) $p->preco_custo_unitario }},
                    saldo: {{ (float) $p->quantidade_estoque }}
                },
            @endforeach
        };

        window.__produtosOptions =
            `@foreach ($produtos as $p)<option value="{{ $p->id }}" class="{{ $p->quantidade_estoque <= 0 ? 'text-rose-500 font-semibold' : '' }}">{{ $p->nome }} ({{ $p->quantidade_estoque <= 0 ? 'SEM ESTOQUE' : 'Saldo: ' . $p->quantidade_estoque_formatada . ' ' . ($p->unidade_armazenamento ?? $p->unidade) }} &bull; Uso em: {{ $p->unidade_aplicacao ?? 'mL' }})</option>@endforeach`;

        function atualizarVisibilidadeContratoProdutos() {
            const rows = document.querySelectorAll('#contrato-produtos-container .contrato-produto-row');
            const emptyState = document.getElementById('empty-contrato-produtos');
            if (emptyState) {
                emptyState.style.display = rows.length > 0 ? 'none' : '';
            }
        }

        function adicionarLinhaProdutoContrato(dados = null) {
            const container = document.getElementById('contrato-produtos-container');
            if (!container) return;

            const idx = Date.now() + Math.floor(Math.random() * 1000) + container.children.length;
            const row = document.createElement('div');
            row.className = 'contrato-produto-row p-3 rounded-lg border space-y-2 animate-fadeIn';
            row.style.borderColor = 'var(--color-border)';
            row.style.backgroundColor = 'var(--color-surface-subtle)';

            row.innerHTML = `
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <div class="flex-1 min-w-0">
                        <select name="produtos[${idx}][id]" class="form-select contrato-produto-select w-full text-xs" required onchange="atualizarContratoProdutoRow(this); recalcularTotais();">
                            <option value="">Selecione o insumo / defensivo...</option>
                            ${window.__produtosOptions}
                        </select>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <div class="relative flex items-center">
                            <input type="number" name="produtos[${idx}][quantidade]" step="any" min="0.0001"
                                   placeholder="Dose prevista" class="form-input contrato-produto-qtd text-left sm:text-right !pr-10 text-xs" style="width: 10.5rem;" required
                                   oninput="atualizarContratoProdutoRow(this); recalcularTotais();" />
                            <span class="contrato-produto-unidade-badge absolute right-2.5 text-xs font-semibold pointer-events-none text-slate-500">
                                mL
                            </span>
                        </div>
                        <button type="button" onclick="this.closest('.contrato-produto-row').remove(); atualizarVisibilidadeContratoProdutos(); recalcularTotais();"
                                class="btn btn-danger-soft btn-sm p-2 shrink-0" title="Remover insumo">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
                <div class="contrato-produto-feedback text-[11px] flex items-center justify-between px-1" style="color: var(--color-slate-500);">
                    <span class="contrato-produto-baixa-preview">Dose estimada por atendimento deste contrato.</span>
                    <span class="contrato-produto-custo-preview font-medium" style="color: var(--color-ink-900);"></span>
                </div>
            `;

            container.appendChild(row);

            if (dados) {
                const sel = row.querySelector('.contrato-produto-select');
                const qtdInput = row.querySelector('.contrato-produto-qtd');
                if (sel && dados.id) sel.value = String(dados.id);
                if (qtdInput && (dados.quantidade !== undefined && dados.quantidade !== null && dados.quantidade !== '')) {
                    qtdInput.value = dados.quantidade;
                }
                if (sel) atualizarContratoProdutoRow(sel);
            }

            atualizarVisibilidadeContratoProdutos();
            recalcularTotais();
        }

        function atualizarContratoProdutoRow(element) {
            const row = element.closest('.contrato-produto-row');
            if (!row) return;

            const sel = row.querySelector('.contrato-produto-select');
            const qtdInput = row.querySelector('.contrato-produto-qtd');
            const badge = row.querySelector('.contrato-produto-unidade-badge');
            const baixaPreview = row.querySelector('.contrato-produto-baixa-preview');
            const custoPreview = row.querySelector('.contrato-produto-custo-preview');

            if (!sel || !sel.value) {
                if (badge) badge.textContent = '';
                if (baixaPreview) baixaPreview.textContent = 'Selecione um insumo para ver o cálculo proporcional.';
                if (custoPreview) custoPreview.textContent = '';
                return;
            }

            const meta = (window.__produtosMetadata && window.__produtosMetadata[sel.value]) || {};
            const unApl = meta.unidade_aplicacao || 'mL';
            const unArm = meta.unidade_armazenamento || 'L';
            const fator = meta.fator || 1;
            const preco = meta.preco || 0;

            if (badge) badge.textContent = unApl;

            const qtd = parseFloat(qtdInput ? qtdInput.value : 0) || 0;
            if (qtd > 0) {
                const fracao = fator > 0 ? (qtd / fator) : qtd;
                const custo = fracao * preco;
                let fracaoStr = fracao.toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 4 });
                let custoStr = custo.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                if (baixaPreview) {
                    baixaPreview.innerHTML = `📉 <strong>Consumo estimado por visita:</strong> ${fracaoStr} ${unArm} (${qtd} ${unApl})`;
                }
                if (custoPreview) {
                    custoPreview.innerHTML = `Custo estimado por visita: <strong class="text-emerald-400">R$ ${custoStr}</strong>`;
                }
                row.dataset.custoUnitario = custo;
            } else {
                if (baixaPreview) baixaPreview.textContent = `Unidade de uso: ${unApl} &bull; Unidade de estoque: ${unArm}`;
                if (custoPreview) custoPreview.textContent = '';
                row.dataset.custoUnitario = 0;
            }
        }

        let comodatoIndex = 0;

        function atualizarVisibilidadeTabelaComodatos() {
            const rows = document.querySelectorAll('#tbody-comodatos .comodato-row');
            const wrapper = document.getElementById('wrapper-tabela-comodatos');
            const emptyState = document.getElementById('empty-comodatos');
            if (rows.length > 0) {
                wrapper.style.display = '';
                emptyState.style.display = 'none';
            } else {
                wrapper.style.display = 'none';
                emptyState.style.display = '';
            }
        }

        function adicionarLinhaComodato(dados = null) {
            const tbody = document.getElementById('tbody-comodatos');
            const tr = document.createElement('tr');
            tr.className = 'comodato-row animate-fadeIn';
            tr.dataset.index = comodatoIndex;

            let opcoesEquip = '<option value="">Selecione o equipamento...</option>';
            catalogoEquipamentos.forEach(eq => {
                const sel = dados && String(dados.equipamento_id) === String(eq.id) ? 'selected' : '';
                opcoesEquip += `<option value="${eq.id}" ${sel}>${eq.label}</option>`;
            });

            let opcoesProd = '<option value="">Sem insumo vinculado</option>';
            catalogoProdutos.forEach(pr => {
                const sel = dados && String(dados.produto_id) === String(pr.id) ? 'selected' : '';
                opcoesProd += `<option value="${pr.id}" ${sel}>${pr.label}</option>`;
            });

            const idVal = dados && dados.id ? dados.id : '';
            const nomeVal = dados && dados.nome_equipamento ? dados.nome_equipamento : '';
            const qtdVal = dados && dados.quantidade ? dados.quantidade : 1;
            const ciclo = obterCicloContrato();
            const obsVal = dados && dados.observacoes ? dados.observacoes : '';

            tr.innerHTML = `
                <td>
                    <input type="hidden" name="comodatos[${comodatoIndex}][id]" value="${idVal}">
                    <input type="hidden" name="comodatos[${comodatoIndex}][nome_equipamento]" value="${nomeVal}">
                    <select name="comodatos[${comodatoIndex}][equipamento_id]" class="form-select text-xs" ${!nomeVal ? 'required' : ''}>
                        ${opcoesEquip}
                    </select>
                </td>
                <td>
                    <input type="number" min="1" step="1" name="comodatos[${comodatoIndex}][quantidade]" required
                        class="form-input text-xs" value="${qtdVal}">
                </td>
                <td>
                    <select name="comodatos[${comodatoIndex}][produto_id]" class="form-select text-xs">
                        ${opcoesProd}
                    </select>
                </td>
                <td>
                    <input type="hidden" name="comodatos[${comodatoIndex}][periodicidade_dias]"
                        class="comodato-periodicidade-input" value="${ciclo.dias}">
                    <span class="badge badge-info text-[11px] comodato-periodicidade-label" title="Segue automaticamente a periodicidade do contrato">
                        ${ciclo.label}
                    </span>
                </td>
                <td>
                    <input type="text" name="comodatos[${comodatoIndex}][observacoes]"
                        class="form-input text-xs" value="${obsVal}" placeholder="Ex: Área externa">
                </td>
                <td class="text-center">
                    <button type="button" onclick="removerLinhaComodato(this)" class="btn btn-danger-soft btn-sm p-1" title="Remover comodato">
                        &times;
                    </button>
                </td>
            `;

            tbody.appendChild(tr);
            comodatoIndex++;
            atualizarVisibilidadeTabelaComodatos();
        }

        function removerLinhaComodato(btn) {
            btn.closest('tr').remove();
            atualizarVisibilidadeTabelaComodatos();
        }

        function parseMoeda(str) {
            if (!str) return 0;
            return parseFloat(str.toString().replace(/\./g, '').replace(',', '.')) || 0;
        }

        function formatarMoeda(num) {
            return num.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function toggleNotaFiscal() {
            const check = document.getElementById('exige_nota_fiscal');
            const wrapper = document.getElementById('wrapper-aliquota-imposto');
            if (check && wrapper) {
                if (check.checked) {
                    wrapper.classList.remove('opacity-40', 'pointer-events-none');
                } else {
                    wrapper.classList.add('opacity-40', 'pointer-events-none');
                }
            }
            recalcularTotais();
        }

        function recalcularTotais() {
            let subtotal = 0;
            document.querySelectorAll('#tbody-itens .item-row').forEach(row => {
                const qtd = parseFloat(row.querySelector('.item-qtd').value) || 0;
                const vlr = parseMoeda(row.querySelector('.item-vlr').value);
                subtotal += (qtd * vlr);
            });

            const desconto = parseMoeda(document.getElementById('desconto').value);
            const total = Math.max(0, subtotal - desconto);

            const exigeNf = document.getElementById('exige_nota_fiscal') ? document.getElementById('exige_nota_fiscal').checked : false;
            const aliquota = exigeNf ? (parseFloat(document.getElementById('percentual_imposto')?.value) || 0) : 0;
            const imposto = round2((total * aliquota) / 100);

            // Custos operacionais previstos por ciclo de faturamento
            const periodicidade = document.getElementById('periodicidade')?.value || 'mensal';
            let visitasCiclo = 1;
            if (periodicidade === 'quinzenal') {
                visitasCiclo = 2;
            } else if (periodicidade === 'semanal') {
                visitasCiclo = 4;
            }

            const diaria = parseMoeda(document.getElementById('custo_diaria_padrao')?.value);
            const deslocamento = parseMoeda(document.getElementById('custo_deslocamento_padrao')?.value);

            // Insumos previstos por visita
            let custoInsumosPorVisita = 0;
            document.querySelectorAll('#contrato-produtos-container .contrato-produto-row').forEach(row => {
                const sel = row.querySelector('.contrato-produto-select');
                const qtdInput = row.querySelector('.contrato-produto-qtd');
                if (sel && sel.value && qtdInput) {
                    const meta = (window.__produtosMetadata && window.__produtosMetadata[sel.value]) || {};
                    const fator = meta.fator || 1;
                    const preco = meta.preco || 0;
                    const qtd = parseFloat(qtdInput.value) || 0;
                    if (qtd > 0) {
                        const fracao = fator > 0 ? (qtd / fator) : qtd;
                        custoInsumosPorVisita += (fracao * preco);
                    }
                }
            });

            const badgeCustoInsumos = document.getElementById('badge-custo-insumos');
            if (badgeCustoInsumos) {
                badgeCustoInsumos.innerText = 'Insumos: R$ ' + formatarMoeda(custoInsumosPorVisita);
            }

            const custoPorVisita = diaria + deslocamento + custoInsumosPorVisita;
            const custoOperacionalTotal = round2(custoPorVisita * visitasCiclo);

            // Lucro Líquido Previsto: Total - Imposto - Custos Operacionais
            const lucroLiquido = round2(total - imposto - custoOperacionalTotal);
            const margem = total > 0 ? (lucroLiquido / total) * 100 : 0;

            document.getElementById('display-total').innerText = 'R$ ' + formatarMoeda(total);
            if (document.getElementById('display-imposto')) {
                document.getElementById('display-imposto').innerText = 'R$ ' + formatarMoeda(imposto);
            }
            if (document.getElementById('display-imposto-hint')) {
                document.getElementById('display-imposto-hint').innerText = exigeNf ? `Alíquota: ${aliquota}% descontada do contrato` : 'Isento de Nota Fiscal';
            }
            if (document.getElementById('display-custos-previstos')) {
                document.getElementById('display-custos-previstos').innerText = 'R$ ' + formatarMoeda(custoOperacionalTotal);
            }
            if (document.getElementById('display-custos-hint')) {
                let hintCustos = `${visitasCiclo}x visita(s) (Diária: R$ ${formatarMoeda(diaria)} + Desloc.: R$ ${formatarMoeda(deslocamento)}`;
                if (custoInsumosPorVisita > 0) {
                    hintCustos += ` + Insumos: R$ ${formatarMoeda(custoInsumosPorVisita)}`;
                }
                hintCustos += `)`;
                document.getElementById('display-custos-hint').innerText = hintCustos;
            }
            if (document.getElementById('display-lucro-liquido')) {
                document.getElementById('display-lucro-liquido').innerText = 'R$ ' + formatarMoeda(lucroLiquido);
                document.getElementById('display-lucro-liquido').className = lucroLiquido >= 0
                    ? 'text-xl font-bold text-emerald-400'
                    : 'text-xl font-bold text-rose-400';
            }
            if (document.getElementById('display-margem-hint')) {
                document.getElementById('display-margem-hint').innerText = `Margem Líquida: ${margem.toFixed(1)}%`;
                document.getElementById('display-margem-hint').className = lucroLiquido >= 0
                    ? 'text-[11px] font-semibold text-emerald-400'
                    : 'text-[11px] font-semibold text-rose-400';
            }
            atualizarResumoParcelas();
        }

        function atualizarHintModeloCobranca() {
            const modelo = document.getElementById('modelo_cobranca')?.value || 'mensal';
            const hint = document.getElementById('hint-modelo-cobranca');
            if (hint) {
                const descricoes = {
                    mensal: 'Cobra 1 parcela por ciclo mensal da vigência (sem duplicar na virada do mês).',
                    pagamento_unico: 'Valor pago uma única vez para toda a validade do contrato (competência no mês inicial, sem repetir nos meses seguintes).',
                    parcelado: 'Divide o valor total do contrato em parcelas com datas e valores personalizados (permite múltiplas parcelas no mesmo mês).',
                    por_visita: 'Fatura individualmente a cada Ordem de Serviço concluída.',
                    fechamento_periodo: 'Valor único fechado para todo o período contratado (lançado apenas no mês inicial).',
                    fixo_anual: 'Cobra 1 parcela por ciclo anual de 12 meses a partir do início.',
                };
                hint.innerText = descricoes[modelo] || '';
            }
            toggleParcelamento();
            atualizarRegraRecebimentoUI();
        }

        let parcelaIndex = 0;

        function toggleParcelamento() {
            const modelo = document.getElementById('modelo_cobranca')?.value || 'mensal';
            const wrapper = document.getElementById('wrapper-parcelamento');
            if (!wrapper) return;

            const ehParcelado = modelo === 'parcelado';
            wrapper.classList.toggle('hidden', !ehParcelado);

            wrapper.querySelectorAll('.parcela-data, .parcela-valor').forEach(el => {
                el.required = ehParcelado;
                el.disabled = !ehParcelado;
            });

            if (ehParcelado) {
                const tbody = document.getElementById('tbody-parcelas');
                const primData = document.getElementById('gerador_primeira_data');
                const dataInicio = document.getElementById('data_inicio');
                if (primData && dataInicio && !primData.value) {
                    primData.value = dataInicio.value;
                }
                if (tbody && tbody.children.length === 0) {
                    gerarParcelasAutomaticas();
                } else {
                    atualizarResumoParcelas();
                }
            }
        }

        function atualizarVisibilidadeTabelaParcelas() {
            const tbody = document.getElementById('tbody-parcelas');
            const wrapper = document.getElementById('wrapper-tabela-parcelas');
            const emptyState = document.getElementById('empty-parcelas');
            if (!tbody || !wrapper || !emptyState) return;

            const rows = tbody.querySelectorAll('.parcela-row');
            rows.forEach((tr, idx) => {
                const badgeNum = tr.querySelector('.parcela-numero');
                if (badgeNum) badgeNum.textContent = (idx + 1) + 'ª';
            });

            if (rows.length > 0) {
                wrapper.style.display = '';
                emptyState.style.display = 'none';
            } else {
                wrapper.style.display = 'none';
                emptyState.style.display = '';
            }
            atualizarResumoParcelas();
        }

        function adicionarLinhaParcela(dados = null) {
            const tbody = document.getElementById('tbody-parcelas');
            if (!tbody) return;

            const modelo = document.getElementById('modelo_cobranca')?.value || 'mensal';
            const ehParcelado = modelo === 'parcelado';
            const defaultData = document.getElementById('data_inicio')?.value || new Date().toISOString().slice(0, 10);
            const dataVal = dados && dados.data_vencimento ? dados.data_vencimento : defaultData;
            const valorNum = dados && dados.valor !== undefined ? parseFloat(dados.valor) : 0;
            const valorStr = isNaN(valorNum) ? '0,00' : formatarMoeda(valorNum);
            const descVal = dados && dados.descricao ? dados.descricao.replace(/"/g, '&quot;') : '';
            const idVal = dados && dados.id ? dados.id : '';
            const paga = !!(dados && dados.paga);

            const statusBadge = paga
                ? '<span class="badge badge-success text-[10px]">Pago</span>'
                : '<span class="badge badge-warning text-[10px]">Pendente</span>';

            const acaoHtml = paga
                ? '<span class="text-[10px]" style="color: var(--color-surface-400);" title="Parcela já liquidada no Caixa">Bloqueada</span>'
                : `<button type="button" onclick="removerLinhaParcela(this)" class="btn btn-danger-soft btn-sm" title="Excluir parcela">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>`;

            const tr = document.createElement('tr');
            tr.className = 'parcela-row animate-fadeIn';
            tr.dataset.paga = paga ? '1' : '0';
            tr.innerHTML = `
                <td class="font-bold text-white text-xs parcela-numero">1ª</td>
                <td>
                    <input type="hidden" name="parcelas[${parcelaIndex}][id]" value="${idVal}">
                    <input type="date" name="parcelas[${parcelaIndex}][data_vencimento]" value="${dataVal}"
                        class="form-input text-xs parcela-data ${paga ? 'opacity-70 cursor-not-allowed' : ''}"
                        ${ehParcelado ? 'required' : 'disabled'} ${paga ? 'readonly' : ''} oninput="atualizarResumoParcelas()">
                </td>
                <td>
                    <input type="text" name="parcelas[${parcelaIndex}][valor]" value="${valorStr}"
                        class="form-input text-xs parcela-valor ${paga ? 'opacity-70 cursor-not-allowed' : ''}"
                        placeholder="0,00" ${ehParcelado ? 'required' : 'disabled'} ${paga ? 'readonly' : ''} oninput="atualizarResumoParcelas()">
                </td>
                <td>
                    <input type="text" name="parcelas[${parcelaIndex}][descricao]" value="${descVal}"
                        class="form-input text-xs" placeholder="Ex: Entrada, Parcela mensal...">
                </td>
                <td class="text-center">${statusBadge}</td>
                <td class="text-right">${acaoHtml}</td>
            `;
            tbody.appendChild(tr);
            parcelaIndex++;
            atualizarVisibilidadeTabelaParcelas();
        }

        function removerLinhaParcela(btn) {
            btn.closest('tr').remove();
            atualizarVisibilidadeTabelaParcelas();
        }

        function adicionarMesesIso(isoDate, meses) {
            const parts = isoDate.split('-').map(Number);
            const ano = parts[0], mes = parts[1] - 1, dia = parts[2];
            const alvo = new Date(ano, mes + meses, 1);
            const ultimoDia = new Date(alvo.getFullYear(), alvo.getMonth() + 1, 0).getDate();
            alvo.setDate(Math.min(dia, ultimoDia));
            const mm = String(alvo.getMonth() + 1).padStart(2, '0');
            const dd = String(alvo.getDate()).padStart(2, '0');
            return `${alvo.getFullYear()}-${mm}-${dd}`;
        }

        function adicionarDiasIso(isoDate, dias) {
            const parts = isoDate.split('-').map(Number);
            const d = new Date(parts[0], parts[1] - 1, parts[2] + dias);
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const dd = String(d.getDate()).padStart(2, '0');
            return `${d.getFullYear()}-${mm}-${dd}`;
        }

        function obterTotalContratoAtual() {
            let subtotal = 0;
            document.querySelectorAll('#tbody-itens .item-row').forEach(row => {
                const qtd = parseFloat(row.querySelector('.item-qtd')?.value) || 0;
                const vlr = parseMoeda(row.querySelector('.item-vlr')?.value);
                subtotal += (qtd * vlr);
            });
            const desconto = parseMoeda(document.getElementById('desconto')?.value);
            return Math.max(0, round2(subtotal - desconto));
        }

        function gerarParcelasAutomaticas() {
            const tbody = document.getElementById('tbody-parcelas');
            if (!tbody) return;

            if (tbody.querySelector('.parcela-row[data-paga="1"]')) {
                alert('Este contrato já possui parcelas pagas no Fluxo de Caixa. Edite ou adicione manualmente as parcelas pendentes restantes.');
                return;
            }

            const qtd = Math.max(1, Math.min(60, parseInt(document.getElementById('gerador_qtd_parcelas')?.value || '3', 10) || 1));
            const primeiraData = document.getElementById('gerador_primeira_data')?.value
                || document.getElementById('data_inicio')?.value
                || new Date().toISOString().slice(0, 10);
            const intervalo = document.getElementById('gerador_intervalo_dias')?.value || 'mensal';
            const total = obterTotalContratoAtual();

            tbody.innerHTML = '';

            const totalCentavos = Math.round(total * 100);
            const baseCentavos = Math.floor(totalCentavos / qtd);
            let resto = totalCentavos - (baseCentavos * qtd);

            for (let i = 0; i < qtd; i++) {
                let centavosParcela = baseCentavos;
                if (i === qtd - 1) {
                    centavosParcela += resto;
                }
                const dataVenc = intervalo === 'mensal'
                    ? adicionarMesesIso(primeiraData, i)
                    : adicionarDiasIso(primeiraData, i * parseInt(intervalo, 10));

                adicionarLinhaParcela({
                    data_vencimento: dataVenc,
                    valor: centavosParcela / 100,
                    descricao: `Parcela ${i + 1}/${qtd}`
                });
            }
        }

        function atualizarResumoParcelas() {
            const totalContrato = obterTotalContratoAtual();
            let soma = 0;
            document.querySelectorAll('#tbody-parcelas .parcela-valor').forEach(input => {
                soma += parseMoeda(input.value);
            });
            soma = round2(soma);
            const diff = round2(totalContrato - soma);

            const elSoma = document.getElementById('resumo-soma-parcelas');
            const elTotal = document.getElementById('resumo-total-contrato-parcelas');
            const elBadge = document.getElementById('badge-status-parcelas');

            if (elSoma) elSoma.innerText = 'R$ ' + formatarMoeda(soma);
            if (elTotal) elTotal.innerText = 'R$ ' + formatarMoeda(totalContrato);
            if (elBadge) {
                if (document.querySelectorAll('#tbody-parcelas .parcela-row').length === 0) {
                    elBadge.className = 'badge badge-neutral text-[11px]';
                    elBadge.innerText = 'Aguardando parcelas';
                } else if (Math.abs(diff) <= 0.01) {
                    elBadge.className = 'badge badge-success text-[11px]';
                    elBadge.innerText = 'Conferido (100% fechado)';
                } else {
                    elBadge.className = 'badge badge-warning text-[11px]';
                    elBadge.innerText = `Diferença: R$ ${formatarMoeda(Math.abs(diff))}`;
                }
            }
        }

        function round2(num) {
            return Math.round((num + Number.EPSILON) * 100) / 100;
        }

        @php
            $produtosIniciais = old('produtos')
                ? array_values(old('produtos'))
                : $contrato->produtos->map(fn($p) => [
                    'id' => $p->id,
                    'quantidade' => (float) $p->pivot->quantidade,
                ])->values()->toArray();

            $comodatosIniciais = old('comodatos')
                ? array_values(old('comodatos'))
                : $contrato->comodatos->map(fn($c) => [
                    'id' => $c->id,
                    'equipamento_id' => $c->equipamento_id,
                    'nome_equipamento' => $c->nome_equipamento,
                    'produto_id' => $c->produto_id,
                    'quantidade' => $c->quantidade,
                    'periodicidade_dias' => $c->periodicidade_dias,
                    'observacoes' => $c->observacoes,
                ])->values()->toArray();

            $parcelasIniciais = old('parcelas')
                ? array_values(old('parcelas'))
                : $contrato->parcelas->map(fn($p) => [
                    'id' => $p->id,
                    'data_vencimento' => $p->data_vencimento?->toDateString(),
                    'valor' => (float) $p->valor,
                    'descricao' => $p->descricao,
                    'paga' => $p->estaPaga(),
                ])->values()->toArray();
        @endphp
        const produtosIniciais = @json($produtosIniciais);
        const comodatosIniciais = @json($comodatosIniciais);
        const parcelasIniciais = @json($parcelasIniciais);

        document.addEventListener('DOMContentLoaded', () => {
            toggleVigencia();
            togglePeriodicidadeConfig();
            toggleNotaFiscal();
            if (Array.isArray(parcelasIniciais) && parcelasIniciais.length > 0) {
                parcelasIniciais.forEach(p => adicionarLinhaParcela(p));
            }
            atualizarHintModeloCobranca();
            if (Array.isArray(produtosIniciais) && produtosIniciais.length > 0) {
                produtosIniciais.forEach(p => adicionarLinhaProdutoContrato(p));
            } else {
                atualizarVisibilidadeContratoProdutos();
            }
            if (Array.isArray(comodatosIniciais) && comodatosIniciais.length > 0) {
                comodatosIniciais.forEach(c => adicionarLinhaComodato(c));
            }
            recalcularTotais();
            atualizarRegraRecebimentoUI();
        });
    </script>
    @include('contratos._regra_recebimento_js')
@endsection
