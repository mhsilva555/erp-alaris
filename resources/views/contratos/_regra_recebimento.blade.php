@php
    $regraAtual = old('regra_recebimento', isset($contrato) ? $contrato->regraRecebimentoEfetiva() : \App\Models\Contrato::REGRA_RECEBIMENTO_INICIO);
    $diasAtuais = old('prazo_recebimento_dias', isset($contrato) ? ($contrato->prazo_recebimento_dias ?? 30) : 30);
    $dataPrevistaAtual = old('data_recebimento_prevista', isset($contrato) && $contrato->data_recebimento_prevista ? $contrato->data_recebimento_prevista->toDateString() : '');
@endphp

<div id="wrapper-regra-recebimento" class="sm:col-span-2 lg:col-span-4 p-4 rounded-xl space-y-3"
    style="background: var(--color-surface-950); border: 1px solid var(--color-surface-800);">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
        <div class="min-w-0">
            <h4 class="text-xs font-bold uppercase tracking-wider text-white" style="color: var(--color-primary-400);">
                Prazo &amp; Regra de Recebimento no Fluxo de Caixa
            </h4>
            <p class="text-[11px] mt-0.5 leading-relaxed" style="color: var(--color-surface-400);">
                Define em qual mês e data o faturamento será lançado no Fluxo de Caixa e no DRE (sem alterar a vigência operacional na Agenda).
            </p>
        </div>
        <span id="badge-preview-recebimento" class="badge badge-info text-[11px] shrink-0 self-start">
            Calculando...
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
        <div>
            <label class="form-label" for="regra_recebimento">Quando Receber / Faturar</label>
            <select id="regra_recebimento" name="regra_recebimento" class="form-select" onchange="atualizarRegraRecebimentoUI()">
                @foreach (\App\Models\Contrato::REGRAS_RECEBIMENTO as $k => $l)
                    <option value="{{ $k }}" {{ $regraAtual === $k ? 'selected' : '' }}>
                        {{ $l }}
                    </option>
                @endforeach
            </select>
            @error('regra_recebimento')
                <span class="text-xs text-rose-400 mt-1 block">{{ $message }}</span>
            @enderror
        </div>

        <div id="wrapper-prazo-recebimento-dias" class="hidden">
            <label class="form-label" for="prazo_recebimento_dias">Prazo (Dias) *</label>
            <input type="number" id="prazo_recebimento_dias" name="prazo_recebimento_dias" min="1" max="3650"
                value="{{ $diasAtuais }}" class="form-input" placeholder="Ex: 30" oninput="atualizarPreviewRecebimento()">
            <span class="form-hint">Quantidade de dias corridos para o vencimento.</span>
            @error('prazo_recebimento_dias')
                <span class="text-xs text-rose-400 mt-1 block">{{ $message }}</span>
            @enderror
        </div>

        <div id="wrapper-data-recebimento-prevista" class="hidden">
            <label class="form-label" for="data_recebimento_prevista">Data Prevista de Recebimento *</label>
            <input type="date" id="data_recebimento_prevista" name="data_recebimento_prevista"
                value="{{ $dataPrevistaAtual }}" class="form-input" onchange="atualizarPreviewRecebimento()">
            <span class="form-hint">Define o vencimento e o mês de competência no Fluxo de Caixa.</span>
            @error('data_recebimento_prevista')
                <span class="text-xs text-rose-400 mt-1 block">{{ $message }}</span>
            @enderror
        </div>

        <div id="wrapper-hint-regra-recebimento" class="sm:col-span-2">
            <span class="form-label hidden sm:block select-none" aria-hidden="true">&nbsp;</span>
            <div class="min-h-[42px] px-3.5 py-2 rounded-lg w-full text-xs flex items-center leading-relaxed"
                style="background: var(--color-surface-900); border: 1px solid var(--color-surface-800); color: var(--color-surface-300);">
                <span id="texto-hint-regra-recebimento"></span>
            </div>
        </div>
    </div>

    @if (! empty($temReceitaAutomaticaPaga) && auth()->user()?->temPermissao('financeiro.alterar_status'))
        <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-xs flex items-start gap-2.5">
            <input type="checkbox" id="reabrir_lancamento_pago" name="reabrir_lancamento_pago" value="1"
                {{ old('reabrir_lancamento_pago') ? 'checked' : '' }} class="form-checkbox rounded mt-0.5">
            <label for="reabrir_lancamento_pago" class="cursor-pointer select-none text-amber-300 leading-relaxed">
                <strong class="block text-amber-200">Reabrir e reaproveitar receita já liquidada no Caixa</strong>
                Este contrato já possui receita marcada como <strong>Paga</strong> no Fluxo de Caixa. Marque esta opção se desejar reabri-la como Pendente e mover o mesmo lançamento para a nova data/regra de recebimento ao salvar.
            </label>
        </div>
    @endif
</div>
