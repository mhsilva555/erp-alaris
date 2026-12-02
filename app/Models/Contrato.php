<?php

namespace App\Models;

use App\Services\ContratoAgendamentoService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contrato extends Model
{
    use SoftDeletes;

    // Status
    public const STATUS_PROPOSTA = 'proposta';

    public const STATUS_RASCUNHO = 'rascunho';

    public const STATUS_ATIVO = 'ativo';

    public const STATUS_SUSPENSO = 'suspenso';

    public const STATUS_ENCERRADO = 'encerrado';

    public const STATUS_CANCELADO = 'cancelado';

    public const STATUS_EXPIRADO = 'expirado';

    public const STATUSES = [
        self::STATUS_PROPOSTA => 'Proposta Comercial',
        self::STATUS_ATIVO => 'Ativo',
        self::STATUS_RASCUNHO => 'Rascunho',
        self::STATUS_SUSPENSO => 'Suspenso',
        self::STATUS_ENCERRADO => 'Encerrado',
        self::STATUS_CANCELADO => 'Cancelado',
        self::STATUS_EXPIRADO => 'Expirado',
    ];

    // Vigência
    public const VIGENCIA_DETERMINADO = 'determinado';

    public const VIGENCIA_INDETERMINADO = 'indeterminado';

    public const VIGENCIAS = [
        self::VIGENCIA_INDETERMINADO => 'Prazo Indeterminado',
        self::VIGENCIA_DETERMINADO => 'Prazo Determinado',
    ];

    // Periodicidade
    public const PERIODICIDADE_UNICO = 'atendimento_unico';

    public const PERIODICIDADE_SEMANAL = 'semanal';

    public const PERIODICIDADE_QUINZENAL = 'quinzenal';

    public const PERIODICIDADE_MENSAL = 'mensal';

    public const PERIODICIDADE_BIMESTRAL = 'bimestral';

    public const PERIODICIDADE_TRIMESTRAL = 'trimestral';

    public const PERIODICIDADE_SEMESTRAL = 'semestral';

    public const PERIODICIDADE_ANUAL = 'anual';

    public const PERIODICIDADE_PERSONALIZADO = 'personalizado';

    public const PERIODICIDADES = [
        self::PERIODICIDADE_MENSAL => 'Mensal',
        self::PERIODICIDADE_QUINZENAL => 'Quinzenal',
        self::PERIODICIDADE_SEMANAL => 'Semanal',
        self::PERIODICIDADE_BIMESTRAL => 'Bimestral',
        self::PERIODICIDADE_TRIMESTRAL => 'Trimestral',
        self::PERIODICIDADE_SEMESTRAL => 'Semestral',
        self::PERIODICIDADE_ANUAL => 'Anual',
        self::PERIODICIDADE_UNICO => 'Atendimento Único / Pontual',
        self::PERIODICIDADE_PERSONALIZADO => 'Personalizado (Intervalo de dias)',
    ];

    // Modelo de Cobrança
    public const MODELO_MENSAL = 'mensal';

    public const MODELO_PAGAMENTO_UNICO = 'pagamento_unico';

    public const MODELO_PARCELADO = 'parcelado';

    public const MODELO_POR_VISITA = 'por_visita';

    public const MODELO_FECHAMENTO_PERIODO = 'fechamento_periodo';

    public const MODELO_FIXO_ANUAL = 'fixo_anual';

    public const MODELOS_COBRANCA = [
        self::MODELO_MENSAL => 'Mensalidade Fixa',
        self::MODELO_PAGAMENTO_UNICO => 'Pagamento Único',
        self::MODELO_PARCELADO => 'Parcelado (Personalizado)',
        self::MODELO_POR_VISITA => 'Por Visita Executada',
        self::MODELO_FECHAMENTO_PERIODO => 'Fechamento por Período',
        self::MODELO_FIXO_ANUAL => 'Anual Fixo',
    ];

    public const CATEGORIAS_RECEITA_AUTOMATICA = [
        'mensalidade_contrato',
        'pagamento_unico_contrato',
        'servico_pontual_contrato',
        'fechamento_contrato',
        'anuidade_contrato',
        'parcela_contrato',
    ];

    // Dias da semana
    public const DIAS_SEMANA = [
        1 => 'Segunda-feira',
        2 => 'Terça-feira',
        3 => 'Quarta-feira',
        4 => 'Quinta-feira',
        5 => 'Sexta-feira',
        6 => 'Sábado',
        0 => 'Domingo',
    ];

    protected $fillable = [
        'numero',
        'cliente_id',
        'unidade_id',
        'titulo',
        'descricao',
        'status',
        'tipo_vigencia',
        'data_inicio',
        'data_fim',
        'permite_renovacao',
        'periodicidade',
        'periodicidade_dias',
        'dia_preferencial',
        'dia_semana',
        'tipo_servico',
        'valor_total',
        'modelo_cobranca',
        'exige_nota_fiscal',
        'percentual_imposto',
        'custo_diaria_padrao',
        'custo_deslocamento_padrao',
        'meio_pagamento_id',
        'condicoes_pagamento',
        'desconto',
        'observacoes_comerciais',
        'proxima_geracao_ate',
    ];

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'data_fim' => 'date',
            'proxima_geracao_ate' => 'date',
            'permite_renovacao' => 'boolean',
            'exige_nota_fiscal' => 'boolean',
            'percentual_imposto' => 'decimal:2',
            'custo_diaria_padrao' => 'decimal:2',
            'custo_deslocamento_padrao' => 'decimal:2',
            'valor_total' => 'decimal:2',
            'desconto' => 'decimal:2',
            'dia_preferencial' => 'integer',
            'dia_semana' => 'integer',
            'periodicidade_dias' => 'integer',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(UnidadeEmpresa::class, 'unidade_id');
    }

    public function dadosEmpresaDocumento(): array
    {
        $this->loadMissing('unidade');

        return Configuracao::dadosEmpresa($this->unidade);
    }

    public function meioPagamento(): BelongsTo
    {
        return $this->belongsTo(MeioPagamento::class, 'meio_pagamento_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ContratoItem::class);
    }

    public function visitas(): HasMany
    {
        return $this->hasMany(Visita::class);
    }

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoFinanceira::class);
    }

    public function parcelas(): HasMany
    {
        return $this->hasMany(ContratoParcela::class)->orderBy('numero_parcela')->orderBy('data_vencimento');
    }

    public function comodatos(): HasMany
    {
        return $this->hasMany(EquipamentoComodato::class);
    }

    public function produtos(): BelongsToMany
    {
        return $this->belongsToMany(Produto::class, 'contrato_produto')
            ->withPivot(['quantidade', 'custo_proporcional'])
            ->withTimestamps();
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ATIVO);
    }

    public function scopePropostas(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PROPOSTA);
    }

    public function estaAtivo(): bool
    {
        return $this->status === self::STATUS_ATIVO;
    }

    public function ehProposta(): bool
    {
        return $this->status === self::STATUS_PROPOSTA;
    }

    public function estaExpirado(): bool
    {
        if ($this->tipo_vigencia === self::VIGENCIA_DETERMINADO && $this->data_fim) {
            return $this->data_fim->isPast();
        }

        return false;
    }

    public function podeAtivar(): bool
    {
        return in_array($this->status, [self::STATUS_PROPOSTA, self::STATUS_RASCUNHO, self::STATUS_SUSPENSO], true);
    }

    public function podeSuspender(): bool
    {
        return $this->status === self::STATUS_ATIVO;
    }

    public function podeCancelar(): bool
    {
        return in_array($this->status, [self::STATUS_PROPOSTA, self::STATUS_RASCUNHO, self::STATUS_ATIVO, self::STATUS_SUSPENSO], true);
    }

    public function podeEncerrar(): bool
    {
        return in_array($this->status, [self::STATUS_ATIVO, self::STATUS_SUSPENSO], true);
    }

    public function podeEditar(): bool
    {
        return ! in_array($this->status, [self::STATUS_CANCELADO, self::STATUS_ENCERRADO], true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            self::STATUS_PROPOSTA => 'badge-info',
            self::STATUS_ATIVO => 'badge-success',
            self::STATUS_RASCUNHO => 'badge-neutral',
            self::STATUS_SUSPENSO => 'badge-warning',
            self::STATUS_EXPIRADO => 'badge-danger',
            self::STATUS_ENCERRADO => 'badge-neutral',
            self::STATUS_CANCELADO => 'badge-danger',
            default => 'badge-neutral',
        };
    }

    public function vigenciaLabel(): string
    {
        return self::VIGENCIAS[$this->tipo_vigencia] ?? ucfirst($this->tipo_vigencia);
    }

    public function periodicidadeLabel(): string
    {
        if ($this->periodicidade === self::PERIODICIDADE_PERSONALIZADO) {
            return "A cada {$this->periodicidade_dias} dias";
        }

        return self::PERIODICIDADES[$this->periodicidade] ?? ucfirst($this->periodicidade);
    }

    public function periodicidadeEmDias(): int
    {
        return match ($this->periodicidade) {
            self::PERIODICIDADE_SEMANAL => 7,
            self::PERIODICIDADE_QUINZENAL => 15,
            self::PERIODICIDADE_MENSAL => 30,
            self::PERIODICIDADE_BIMESTRAL => 60,
            self::PERIODICIDADE_TRIMESTRAL => 90,
            self::PERIODICIDADE_SEMESTRAL => 180,
            self::PERIODICIDADE_ANUAL => 365,
            self::PERIODICIDADE_PERSONALIZADO => max(1, (int) ($this->periodicidade_dias ?: 30)),
            default => 30,
        };
    }

    public function calcularProximaDataReposicao(?Carbon $aposData = null): Carbon
    {
        $ref = ($aposData ?? $this->data_inicio ?? now())->copy()->startOfDay();

        return app(ContratoAgendamentoService::class)->calcularProximaData($this, $ref);
    }

    public function modeloCobrancaLabel(): string
    {
        return self::MODELOS_COBRANCA[$this->modelo_cobranca] ?? ucfirst($this->modelo_cobranca);
    }

    public function tipoServicoLabel(): string
    {
        return Visita::TIPOS_SERVICO[$this->tipo_servico] ?? ucfirst($this->tipo_servico);
    }

    public function recalcularValorTotal(): float
    {
        $subtotal = (float) $this->itens()->sum('valor_total');
        $desconto = (float) $this->desconto;
        $total = max(0, $subtotal - $desconto);

        $this->update(['valor_total' => $total]);

        return $total;
    }

    public function valorImposto(): float
    {
        if (! $this->exige_nota_fiscal || (float) $this->percentual_imposto <= 0) {
            return 0.00;
        }

        return round((float) $this->valor_total * ((float) $this->percentual_imposto / 100), 2);
    }

    public function valorLiquidoDisponivel(): float
    {
        return round((float) $this->valor_total - $this->valorImposto(), 2);
    }

    public function visitasPrevistasPorCiclo(): int
    {
        return match ($this->periodicidade) {
            self::PERIODICIDADE_SEMANAL => 4,
            self::PERIODICIDADE_QUINZENAL => 2,
            default => 1,
        };
    }

    public function custoInsumosPrevistoPorVisita(): float
    {
        if ($this->relationLoaded('produtos')) {
            return (float) $this->produtos->sum(fn ($p) => (float) ($p->pivot->custo_proporcional ?? 0));
        }

        return (float) $this->produtos()->sum('custo_proporcional');
    }

    public function custoOperacionalPrevisto(): float
    {
        $visitas = $this->visitasPrevistasPorCiclo();
        $diaria = (float) ($this->custo_diaria_padrao ?? 0.0);
        $deslocamento = (float) ($this->custo_deslocamento_padrao ?? 0.0);
        $insumos = $this->custoInsumosPrevistoPorVisita();

        return round(($diaria + $deslocamento + $insumos) * $visitas, 2);
    }

    public function lucroLiquidoPrevisto(): float
    {
        return round($this->valorLiquidoDisponivel() - $this->custoOperacionalPrevisto(), 2);
    }

    public function margemLiquidaPrevista(): float
    {
        $bruto = (float) $this->valor_total;
        if ($bruto <= 0) {
            return 0.0;
        }

        return round(($this->lucroLiquidoPrevisto() / $bruto) * 100, 1);
    }

    public function custoTotalVisitasNoPeriodo(Carbon $inicio, Carbon $fim): float
    {
        $visitas = $this->visitas()
            ->where('status', '!=', Visita::STATUS_CANCELADA)
            ->whereDate('data_hora', '>=', $inicio->toDateString())
            ->whereDate('data_hora', '<=', $fim->toDateString())
            ->get();

        return round((float) $visitas->sum(function ($v) {
            return (float) $v->custo_produtos + (float) $v->custo_mao_de_obra + (float) $v->custo_deslocamento + (float) $v->gastos_adicionais;
        }), 2);
    }

    public function valorFaturadoNoPeriodo(Carbon $inicio, Carbon $fim): float
    {
        if (! $this->estaAtivo() || (float) $this->valor_total <= 0 || ! $this->cobrancaCentralizada()) {
            return 0.00;
        }

        if ($this->ehParcelado()) {
            if ($this->relationLoaded('parcelas')) {
                return round((float) $this->parcelas->filter(function (ContratoParcela $p) use ($inicio, $fim) {
                    return $p->data_vencimento
                        && $p->data_vencimento->toDateString() >= $inicio->toDateString()
                        && $p->data_vencimento->toDateString() <= $fim->toDateString();
                })->sum('valor'), 2);
            }

            return round((float) $this->parcelas()
                ->whereDate('data_vencimento', '>=', $inicio->toDateString())
                ->whereDate('data_vencimento', '<=', $fim->toDateString())
                ->sum('valor'), 2);
        }

        if ($inicio->isSameMonth($fim)) {
            return $this->deveGerarFaturamentoNoMes($inicio) ? (float) $this->valor_total : 0.00;
        }

        if ($inicio->diffInDays($fim) <= 7) {
            return ($this->deveGerarFaturamentoNoMes($inicio) || $this->deveGerarFaturamentoNoMes($fim))
                ? (float) $this->valor_total
                : 0.00;
        }

        $total = 0.00;
        $cursor = $inicio->copy()->startOfMonth();
        $limite = $fim->copy()->startOfMonth();
        while ($cursor->lte($limite)) {
            if ($this->deveGerarFaturamentoNoMes($cursor)) {
                $total += (float) $this->valor_total;
            }
            $cursor->addMonthNoOverflow();
        }

        return round($total, 2);
    }

    public function impostoNoPeriodo(Carbon $inicio, Carbon $fim): float
    {
        if (! $this->exige_nota_fiscal || (float) $this->percentual_imposto <= 0) {
            return 0.00;
        }

        return round($this->valorFaturadoNoPeriodo($inicio, $fim) * ((float) $this->percentual_imposto / 100), 2);
    }

    public function valorLiquidoNoPeriodo(Carbon $inicio, Carbon $fim): float
    {
        return round($this->valorFaturadoNoPeriodo($inicio, $fim) - $this->impostoNoPeriodo($inicio, $fim), 2);
    }

    public function saldoVerbaNoPeriodo(Carbon $inicio, Carbon $fim): float
    {
        return round($this->valorLiquidoNoPeriodo($inicio, $fim) - $this->custoTotalVisitasNoPeriodo($inicio, $fim), 2);
    }

    public function ehAtendimentoUnico(): bool
    {
        return $this->periodicidade === self::PERIODICIDADE_UNICO;
    }

    public function ehParcelado(): bool
    {
        return $this->modelo_cobranca === self::MODELO_PARCELADO;
    }

    public function ehCobrancaUnica(): bool
    {
        return $this->ehAtendimentoUnico() || in_array($this->modelo_cobranca, [
            self::MODELO_PAGAMENTO_UNICO,
            self::MODELO_FECHAMENTO_PERIODO,
        ], true);
    }

    public function cobrancaCentralizada(): bool
    {
        return $this->ehAtendimentoUnico() || in_array($this->modelo_cobranca, [
            self::MODELO_MENSAL,
            self::MODELO_PAGAMENTO_UNICO,
            self::MODELO_PARCELADO,
            self::MODELO_FIXO_ANUAL,
            self::MODELO_FECHAMENTO_PERIODO,
        ], true);
    }

    public function deveGerarFaturamentoNoMes(string|Carbon $mes): bool
    {
        if (! $this->estaAtivo() || (float) $this->valor_total <= 0) {
            return false;
        }

        if (! $this->cobrancaCentralizada()) {
            return false;
        }

        $mesRef = is_string($mes)
            ? Carbon::parse($mes.(strlen($mes) === 7 ? '-01' : ''))
            : $mes->copy();

        $inicioMes = $mesRef->copy()->startOfMonth();
        $fimMes = $mesRef->copy()->endOfMonth();

        if ($this->ehParcelado()) {
            if ($this->relationLoaded('parcelas')) {
                return $this->parcelas->contains(function (ContratoParcela $p) use ($inicioMes, $fimMes) {
                    return $p->data_vencimento
                        && $p->data_vencimento->toDateString() >= $inicioMes->toDateString()
                        && $p->data_vencimento->toDateString() <= $fimMes->toDateString();
                });
            }

            return $this->parcelas()
                ->whereDate('data_vencimento', '>=', $inicioMes->toDateString())
                ->whereDate('data_vencimento', '<=', $fimMes->toDateString())
                ->exists();
        }

        // Se o contrato começa após este mês, não gera
        if (! $this->data_inicio || $this->data_inicio->gt($fimMes)) {
            return false;
        }

        // Se tem data de término e o mês é posterior ao término, não gera
        if ($this->tipo_vigencia === self::VIGENCIA_DETERMINADO && $this->data_fim && $this->data_fim->lt($inicioMes)) {
            return false;
        }

        $inicioContratoMes = $this->data_inicio->copy()->startOfMonth();

        // Contratos de pagamento único, fechamento por período ou atendimento pontual faturam apenas no mês inicial
        if ($this->ehCobrancaUnica()) {
            return $inicioContratoMes->equalTo($inicioMes);
        }

        $diffMeses = (($inicioMes->year - $inicioContratoMes->year) * 12) + ($inicioMes->month - $inicioContratoMes->month);
        if ($diffMeses < 0) {
            return false;
        }

        // Contratos anuais fixos faturam apenas 1 vez a cada ciclo de 12 meses a partir do mês inicial
        if ($this->modelo_cobranca === self::MODELO_FIXO_ANUAL) {
            if ($diffMeses % 12 !== 0) {
                return false;
            }

            if ($this->tipo_vigencia === self::VIGENCIA_DETERMINADO && $this->data_fim && $diffMeses > 0) {
                $inicioCiclo = $this->data_inicio->copy()->addMonthsNoOverflow($diffMeses)->startOfDay();

                return $inicioCiclo->lt($this->data_fim->copy()->startOfDay());
            }

            return true;
        }

        // Contratos mensais com prazo determinado faturam apenas ciclos mensais iniciados antes da data de término
        // (ex.: 10/12/2026 a 10/01/2027 corresponde a 1 ciclo mensal em 12/2026, sem duplicar em 01/2027)
        if ($this->tipo_vigencia === self::VIGENCIA_DETERMINADO && $this->data_fim) {
            if ($diffMeses === 0) {
                return true;
            }

            $inicioCiclo = $this->data_inicio->copy()->addMonthsNoOverflow($diffMeses)->startOfDay();

            return $inicioCiclo->lt($this->data_fim->copy()->startOfDay());
        }

        return true;
    }

    public function sincronizarMovimentacaoMes(string|Carbon $mes): ?MovimentacaoFinanceira
    {
        $mesRef = is_string($mes)
            ? Carbon::parse($mes.(strlen($mes) === 7 ? '-01' : ''))
            : $mes->copy();

        $inicioMes = $mesRef->copy()->startOfMonth();
        $fimMes = $mesRef->copy()->endOfMonth();

        if ($this->ehParcelado() && $this->estaAtivo()) {
            return $this->sincronizarParcelasNoMes($mesRef);
        }

        if (! $this->deveGerarFaturamentoNoMes($mesRef)) {
            MovimentacaoFinanceira::where('contrato_id', $this->id)
                ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
                ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
                ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
                ->whereBetween('data_competencia', [$inicioMes->toDateString(), $fimMes->toDateString()])
                ->delete();

            return null;
        }

        $dia = $this->dia_preferencial ?: ($this->data_inicio ? $this->data_inicio->day : 1);
        $diaAjustado = min((int) $dia, $inicioMes->daysInMonth);
        $dataVencimento = $inicioMes->copy()->day($diaAjustado)->toDateString();
        $dataCompetencia = $inicioMes->toDateString();

        $this->loadMissing('cliente');
        if ($this->modelo_cobranca === self::MODELO_PAGAMENTO_UNICO) {
            $categoria = 'pagamento_unico_contrato';
            $prefixoDescricao = 'Pagamento Único Contrato';
        } elseif ($this->ehAtendimentoUnico()) {
            $categoria = 'servico_pontual_contrato';
            $prefixoDescricao = 'Serviço Pontual Contrato';
        } elseif ($this->modelo_cobranca === self::MODELO_FECHAMENTO_PERIODO) {
            $categoria = 'fechamento_contrato';
            $prefixoDescricao = 'Fechamento Contrato';
        } elseif ($this->modelo_cobranca === self::MODELO_FIXO_ANUAL) {
            $categoria = 'anuidade_contrato';
            $prefixoDescricao = 'Anuidade Contrato';
        } else {
            $categoria = 'mensalidade_contrato';
            $prefixoDescricao = 'Mensalidade Contrato';
        }
        $descricao = "{$prefixoDescricao} #{$this->numero}".($this->cliente ? " — {$this->cliente->nome}" : '');

        $mov = MovimentacaoFinanceira::where('contrato_id', $this->id)
            ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
            ->whereNull('contrato_parcela_id')
            ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
            ->whereBetween('data_competencia', [$inicioMes->toDateString(), $fimMes->toDateString()])
            ->first();

        if ($mov) {
            if ($mov->status === MovimentacaoFinanceira::STATUS_PENDENTE) {
                $mov->valor = (float) $this->valor_total;
                $mov->categoria = $categoria;
                $mov->descricao = $descricao;
                $mov->data_vencimento = $dataVencimento;
                $mov->cliente_id = $this->cliente_id;
                $mov->save();
            }

            return $mov;
        }

        return MovimentacaoFinanceira::create([
            'contrato_id' => $this->id,
            'cliente_id' => $this->cliente_id,
            'tipo' => MovimentacaoFinanceira::TIPO_RECEITA,
            'categoria' => $categoria,
            'descricao' => $descricao,
            'valor' => (float) $this->valor_total,
            'data_competencia' => $dataCompetencia,
            'data_vencimento' => $dataVencimento,
            'status' => MovimentacaoFinanceira::STATUS_PENDENTE,
        ]);
    }

    protected function sincronizarParcelasNoMes(Carbon $mesRef): ?MovimentacaoFinanceira
    {
        $inicioMes = $mesRef->copy()->startOfMonth();
        $fimMes = $mesRef->copy()->endOfMonth();

        $this->loadMissing(['cliente', 'parcelas']);
        $totalParcelas = $this->parcelas->count();

        $parcelasMes = $this->parcelas->filter(function (ContratoParcela $p) use ($inicioMes, $fimMes) {
            return $p->data_vencimento
                && $p->data_vencimento->toDateString() >= $inicioMes->toDateString()
                && $p->data_vencimento->toDateString() <= $fimMes->toDateString();
        })->values();

        $parcelaIdsMes = $parcelasMes->pluck('id')->all();

        // Remove lançamentos automáticos pendentes do mês que não pertencem mais às parcelas deste mês
        MovimentacaoFinanceira::where('contrato_id', $this->id)
            ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
            ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
            ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
            ->whereBetween('data_competencia', [$inicioMes->toDateString(), $fimMes->toDateString()])
            ->where(function ($q) use ($parcelaIdsMes) {
                $q->whereNull('contrato_parcela_id');
                if (! empty($parcelaIdsMes)) {
                    $q->orWhereNotIn('contrato_parcela_id', $parcelaIdsMes);
                }
            })
            ->delete();

        $primeiraMov = null;
        foreach ($parcelasMes as $parcela) {
            $descricao = "Parcela {$parcela->numero_parcela}/{$totalParcelas} Contrato #{$this->numero}"
                .($this->cliente ? " — {$this->cliente->nome}" : '')
                .($parcela->descricao ? " ({$parcela->descricao})" : '');
            $dataParcela = $parcela->data_vencimento->toDateString();

            $mov = MovimentacaoFinanceira::where('contrato_parcela_id', $parcela->id)->first();

            if ($mov) {
                if ($mov->status === MovimentacaoFinanceira::STATUS_PENDENTE) {
                    $mov->valor = (float) $parcela->valor;
                    $mov->categoria = 'parcela_contrato';
                    $mov->descricao = $descricao;
                    $mov->data_competencia = $dataParcela;
                    $mov->data_vencimento = $dataParcela;
                    $mov->cliente_id = $this->cliente_id;
                    $mov->save();
                }
            } else {
                $mov = MovimentacaoFinanceira::create([
                    'contrato_id' => $this->id,
                    'contrato_parcela_id' => $parcela->id,
                    'cliente_id' => $this->cliente_id,
                    'tipo' => MovimentacaoFinanceira::TIPO_RECEITA,
                    'categoria' => 'parcela_contrato',
                    'descricao' => $descricao,
                    'valor' => (float) $parcela->valor,
                    'data_competencia' => $dataParcela,
                    'data_vencimento' => $dataParcela,
                    'status' => MovimentacaoFinanceira::STATUS_PENDENTE,
                ]);
            }

            if ($primeiraMov === null) {
                $primeiraMov = $mov;
            }
        }

        return $primeiraMov;
    }

    public function reconciliarMovimentacoesFinanceiras(): void
    {
        $this->load(['parcelas']);

        $pendentes = MovimentacaoFinanceira::where('contrato_id', $this->id)
            ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
            ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
            ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
            ->get();

        if (! $this->estaAtivo()) {
            foreach ($pendentes as $mov) {
                $mov->delete();
            }

            return;
        }

        if ($this->ehParcelado()) {
            $parcelasPorId = $this->parcelas->keyBy('id');

            foreach ($pendentes as $mov) {
                $parcela = $mov->contrato_parcela_id ? $parcelasPorId->get($mov->contrato_parcela_id) : null;
                if (! $parcela || ! $mov->data_competencia || $mov->data_competencia->format('Y-m') !== $parcela->data_vencimento->format('Y-m')) {
                    $mov->delete();
                }
            }

            $mesesParcelas = $this->parcelas
                ->map(fn (ContratoParcela $p) => $p->data_vencimento->format('Y-m'))
                ->unique()
                ->values();

            foreach ($mesesParcelas as $mesStr) {
                $this->sincronizarMovimentacaoMes($mesStr);
            }

            return;
        }

        foreach ($pendentes as $mov) {
            if ($mov->contrato_parcela_id !== null || ! $mov->data_competencia || ! $this->deveGerarFaturamentoNoMes($mov->data_competencia)) {
                $mov->delete();
            }
        }

        if ($this->data_inicio) {
            $this->sincronizarMovimentacaoMes($this->data_inicio);
        }
        $this->sincronizarMovimentacaoMes(now());
    }

    public static function sincronizarContratosAtivosNoMes(string|Carbon $mes): void
    {
        $mesRef = is_string($mes)
            ? Carbon::parse($mes.(strlen($mes) === 7 ? '-01' : ''))
            : $mes->copy();

        $inicioMes = $mesRef->copy()->startOfMonth();
        $fimMes = $mesRef->copy()->endOfMonth();

        $contratos = self::with(['cliente', 'parcelas'])
            ->where('status', self::STATUS_ATIVO)
            ->where(function ($query) use ($inicioMes, $fimMes) {
                $query->where(function ($vig) use ($inicioMes, $fimMes) {
                    $vig->where('valor_total', '>', 0)
                        ->whereDate('data_inicio', '<=', $fimMes->toDateString())
                        ->where(function ($q) use ($inicioMes) {
                            $q->whereNull('data_fim')
                                ->orWhereDate('data_fim', '>=', $inicioMes->toDateString());
                        });
                })->orWhereHas('parcelas', function ($parcelaQuery) use ($inicioMes, $fimMes) {
                    $parcelaQuery->whereDate('data_vencimento', '>=', $inicioMes->toDateString())
                        ->whereDate('data_vencimento', '<=', $fimMes->toDateString());
                })->orWhereHas('movimentacoes', function ($movQuery) use ($inicioMes, $fimMes) {
                    $movQuery->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
                        ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
                        ->whereBetween('data_competencia', [$inicioMes->toDateString(), $fimMes->toDateString()]);
                });
            })
            ->get();

        foreach ($contratos as $contrato) {
            $contrato->sincronizarMovimentacaoMes($mesRef);
        }
    }

    public static function gerarProximoNumero(): string
    {
        $ano = now()->year;
        $ultimo = self::withTrashed()->where('numero', 'like', "CTR-{$ano}-%")->orderByDesc('id')->first();

        if ($ultimo && preg_match('/CTR-\d{4}-(\d+)/', $ultimo->numero, $matches)) {
            $seq = (int) $matches[1] + 1;
        } else {
            $seq = 1;
        }

        return sprintf('CTR-%d-%04d', $ano, $seq);
    }
}
