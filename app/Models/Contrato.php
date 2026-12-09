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
use Illuminate\Support\Collection;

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

    // Regra de Recebimento / Prazo de Faturamento
    public const REGRA_RECEBIMENTO_INICIO = 'inicio_contrato';

    public const REGRA_RECEBIMENTO_TERMINO = 'termino_servico';

    public const REGRA_RECEBIMENTO_DIAS_INICIO = 'dias_apos_inicio';

    public const REGRA_RECEBIMENTO_DIAS_TERMINO = 'dias_apos_termino';

    public const REGRA_RECEBIMENTO_DATA_ESPECIFICA = 'data_especifica';

    public const REGRAS_RECEBIMENTO = [
        self::REGRA_RECEBIMENTO_INICIO => 'No início da vigência / ciclo (Padrão)',
        self::REGRA_RECEBIMENTO_TERMINO => 'No término do serviço / contrato',
        self::REGRA_RECEBIMENTO_DIAS_INICIO => 'Prazo em dias após o início',
        self::REGRA_RECEBIMENTO_DIAS_TERMINO => 'Prazo em dias após o término',
        self::REGRA_RECEBIMENTO_DATA_ESPECIFICA => 'Data específica de recebimento',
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
        'regra_recebimento',
        'prazo_recebimento_dias',
        'data_recebimento_prevista',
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
            'data_recebimento_prevista' => 'date',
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
            'prazo_recebimento_dias' => 'integer',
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

    public function scopeCandidatosFaturamentoNoPeriodo(Builder $query, Carbon $inicio, Carbon $fim): Builder
    {
        $inicioStr = $inicio->toDateString();
        $fimStr = $fim->toDateString();

        return $query->where('status', self::STATUS_ATIVO)
            ->where(function (Builder $root) use ($inicioStr, $fimStr) {
                $root->where(function (Builder $vig) use ($inicioStr, $fimStr) {
                    $vig->where('valor_total', '>', 0)
                        ->whereDate('data_inicio', '<=', $fimStr)
                        ->where(function (Builder $q) use ($inicioStr) {
                            $q->whereNull('data_fim')
                                ->orWhereDate('data_fim', '>=', $inicioStr)
                                ->orWhere('regra_recebimento', '!=', self::REGRA_RECEBIMENTO_INICIO);
                        });
                })->orWhere(function (Builder $dataEsp) use ($inicioStr, $fimStr) {
                    $dataEsp->where('valor_total', '>', 0)
                        ->where('regra_recebimento', self::REGRA_RECEBIMENTO_DATA_ESPECIFICA)
                        ->whereNotNull('data_recebimento_prevista')
                        ->whereDate('data_recebimento_prevista', '>=', $inicioStr)
                        ->whereDate('data_recebimento_prevista', '<=', $fimStr);
                })->orWhereHas('parcelas', function (Builder $parcelaQuery) use ($inicioStr, $fimStr) {
                    $parcelaQuery->whereDate('data_vencimento', '>=', $inicioStr)
                        ->whereDate('data_vencimento', '<=', $fimStr);
                })->orWhereHas('movimentacoes', function (Builder $movQuery) use ($inicioStr, $fimStr) {
                    $movQuery->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
                        ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
                        ->whereBetween('data_competencia', [$inicioStr, $fimStr]);
                });
            });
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

    public function regraRecebimentoEfetiva(): string
    {
        return $this->regra_recebimento ?: self::REGRA_RECEBIMENTO_INICIO;
    }

    public function regraRecebimentoLabel(): string
    {
        $regra = $this->regraRecebimentoEfetiva();

        return self::REGRAS_RECEBIMENTO[$regra] ?? ucfirst($regra);
    }

    public function regraRecebimentoResumo(): string
    {
        $regra = $this->regraRecebimentoEfetiva();
        $dias = max(0, (int) ($this->prazo_recebimento_dias ?? 0));
        $dataPrev = $this->proximaDataRecebimentoPrevista();
        $sufixoData = $dataPrev ? ' ('.$dataPrev->format('d/m/Y').')' : '';

        return match ($regra) {
            self::REGRA_RECEBIMENTO_TERMINO => 'No término do serviço'.$sufixoData,
            self::REGRA_RECEBIMENTO_DIAS_INICIO => "{$dias} dia(s) após o início".$sufixoData,
            self::REGRA_RECEBIMENTO_DIAS_TERMINO => "{$dias} dia(s) após o término".$sufixoData,
            self::REGRA_RECEBIMENTO_DATA_ESPECIFICA => 'Data específica'.$sufixoData,
            default => 'No início da vigência / ciclo'.$sufixoData,
        };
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

    public function possuiCicloUnico(): bool
    {
        if ($this->ehCobrancaUnica()) {
            return true;
        }

        if (! $this->cobrancaCentralizada() || $this->ehParcelado()) {
            return false;
        }

        if ($this->tipo_vigencia === self::VIGENCIA_DETERMINADO && $this->data_inicio && $this->data_fim) {
            $step = $this->modelo_cobranca === self::MODELO_FIXO_ANUAL ? 12 : 1;

            return $this->data_inicio->copy()->startOfDay()->addMonthsNoOverflow($step)->gte($this->data_fim->copy()->startOfDay());
        }

        return false;
    }

    public function calcularDataVencimentoUnica(): ?Carbon
    {
        if (! $this->data_inicio) {
            return null;
        }

        $regra = $this->regraRecebimentoEfetiva();
        $inicio = $this->data_inicio->copy()->startOfDay();
        $termino = ($this->data_fim ?? $this->data_inicio)->copy()->startOfDay();

        return match ($regra) {
            self::REGRA_RECEBIMENTO_TERMINO => $termino,
            self::REGRA_RECEBIMENTO_DIAS_INICIO => $inicio->copy()->addDays(max(0, (int) ($this->prazo_recebimento_dias ?? 0))),
            self::REGRA_RECEBIMENTO_DIAS_TERMINO => $termino->copy()->addDays(max(0, (int) ($this->prazo_recebimento_dias ?? 0))),
            self::REGRA_RECEBIMENTO_DATA_ESPECIFICA => $this->data_recebimento_prevista
                ? $this->data_recebimento_prevista->copy()->startOfDay()
                : $inicio,
            default => $inicio->copy()->startOfMonth()->day(
                min((int) ($this->dia_preferencial ?: $inicio->day), $inicio->daysInMonth)
            ),
        };
    }

    public function proximaDataRecebimentoPrevista(): ?Carbon
    {
        if ($this->ehParcelado()) {
            $this->loadMissing('parcelas');
            $pendente = $this->parcelas->first(fn (ContratoParcela $p) => ! $p->estaPaga());

            return ($pendente ?? $this->parcelas->first())?->data_vencimento?->copy();
        }

        if ($this->ehCobrancaUnica()) {
            return $this->calcularDataVencimentoUnica();
        }

        if (! $this->data_inicio || ! $this->cobrancaCentralizada()) {
            return null;
        }

        $step = $this->modelo_cobranca === self::MODELO_FIXO_ANUAL ? 12 : 1;

        return $this->calcularDataVencimentoCiclo(0, $step);
    }

    protected function calcularDataVencimentoCiclo(int $k, int $step): Carbon
    {
        $regra = $this->regraRecebimentoEfetiva();
        $mesCiclo = $this->data_inicio->copy()->startOfMonth()->addMonthsNoOverflow($k);
        $dia = $this->dia_preferencial ?: $this->data_inicio->day;
        $ancoraCiclo = $mesCiclo->copy()->day(min((int) $dia, $mesCiclo->daysInMonth));

        if ($regra === self::REGRA_RECEBIMENTO_DATA_ESPECIFICA && $this->data_recebimento_prevista) {
            return $this->data_recebimento_prevista->copy()->startOfDay()->addMonthsNoOverflow($k);
        }

        if ($regra === self::REGRA_RECEBIMENTO_TERMINO || $regra === self::REGRA_RECEBIMENTO_DIAS_TERMINO) {
            $fimCiclo = $this->data_inicio->copy()->startOfDay()->addMonthsNoOverflow($k + $step);
            if ($this->tipo_vigencia === self::VIGENCIA_DETERMINADO && $this->data_fim && $this->data_fim->copy()->startOfDay()->lt($fimCiclo)) {
                $fimCiclo = $this->data_fim->copy()->startOfDay();
            }

            if ($regra === self::REGRA_RECEBIMENTO_DIAS_TERMINO) {
                return $fimCiclo->copy()->addDays(max(0, (int) ($this->prazo_recebimento_dias ?? 0)));
            }

            return $fimCiclo;
        }

        if ($regra === self::REGRA_RECEBIMENTO_DIAS_INICIO) {
            return $ancoraCiclo->copy()->addDays(max(0, (int) ($this->prazo_recebimento_dias ?? 0)));
        }

        return $ancoraCiclo;
    }

    /**
     * Retorna as datas de vencimento/faturamento de ciclos deste contrato que caem no mês informado.
     *
     * @return array<int, Carbon>
     */
    public function calcularDatasCicloNoMes(Carbon $mesRef): array
    {
        if (! $this->estaAtivo() || (float) $this->valor_total <= 0 || ! $this->cobrancaCentralizada() || $this->ehParcelado()) {
            return [];
        }

        if (! $this->data_inicio) {
            return [];
        }

        $inicioMes = $mesRef->copy()->startOfMonth()->startOfDay();
        $fimMes = $mesRef->copy()->endOfMonth()->startOfDay();

        if ($this->ehCobrancaUnica()) {
            $dataUnica = $this->calcularDataVencimentoUnica();
            if ($dataUnica && $dataUnica->betweenIncluded($inicioMes, $fimMes)) {
                return [$dataUnica];
            }

            return [];
        }

        $step = $this->modelo_cobranca === self::MODELO_FIXO_ANUAL ? 12 : 1;
        $regra = $this->regraRecebimentoEfetiva();
        $datas = [];

        for ($k = 0; $k < 600; $k += $step) {
            $inicioCiclo = $this->data_inicio->copy()->startOfDay()->addMonthsNoOverflow($k);

            if ($this->tipo_vigencia === self::VIGENCIA_DETERMINADO && $this->data_fim) {
                $fimContrato = $this->data_fim->copy()->startOfDay();
                if ($k === 0 && $this->data_inicio->copy()->startOfDay()->gt($fimContrato)) {
                    break;
                }
                if ($k > 0 && $inicioCiclo->gte($fimContrato)) {
                    break;
                }
            }

            $dataVencCiclo = $this->calcularDataVencimentoCiclo($k, $step);

            if ($dataVencCiclo->betweenIncluded($inicioMes, $fimMes)) {
                $datas[] = $dataVencCiclo;
            }

            if ($k > 0 && $inicioCiclo->gt($fimMes) && ($regra !== self::REGRA_RECEBIMENTO_DATA_ESPECIFICA || $dataVencCiclo->gt($fimMes))) {
                break;
            }
            if ($regra === self::REGRA_RECEBIMENTO_DATA_ESPECIFICA && $dataVencCiclo->gt($fimMes)) {
                break;
            }
        }

        return $datas;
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

        return ! empty($this->calcularDatasCicloNoMes($mesRef));
    }

    public function sincronizarMovimentacaoMes(string|Carbon $mes, ?Collection $poolReaproveitaveis = null): ?MovimentacaoFinanceira
    {
        $mesRef = is_string($mes)
            ? Carbon::parse($mes.(strlen($mes) === 7 ? '-01' : ''))
            : $mes->copy();

        $inicioMes = $mesRef->copy()->startOfMonth();
        $fimMes = $mesRef->copy()->endOfMonth();

        if ($this->ehParcelado() && $this->estaAtivo()) {
            return $this->sincronizarParcelasNoMes($mesRef, $poolReaproveitaveis);
        }

        $datasCiclo = $this->calcularDatasCicloNoMes($mesRef);

        if (empty($datasCiclo)) {
            $queryDelete = MovimentacaoFinanceira::where('contrato_id', $this->id)
                ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
                ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
                ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
                ->whereBetween('data_competencia', [$inicioMes->toDateString(), $fimMes->toDateString()]);

            if ($poolReaproveitaveis && $poolReaproveitaveis->isNotEmpty()) {
                $queryDelete->whereNotIn('id', $poolReaproveitaveis->pluck('id')->all());
            }

            $queryDelete->delete();

            return null;
        }

        $dataVencimentoObj = $datasCiclo[0];
        $dataVencimento = $dataVencimentoObj->toDateString();
        $dataCompetencia = $this->regraRecebimentoEfetiva() === self::REGRA_RECEBIMENTO_INICIO
            ? $inicioMes->toDateString()
            : $dataVencimento;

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
                $mov->data_competencia = $dataCompetencia;
                $mov->data_vencimento = $dataVencimento;
                $mov->cliente_id = $this->cliente_id;
                $mov->save();
            }

            return $mov;
        }

        // Reaproveita in-place um lançamento pendente existente de outro mês que não é mais válido (evita recriação)
        $reutilizavel = null;
        if ($poolReaproveitaveis && $poolReaproveitaveis->isNotEmpty()) {
            $reutilizavel = $poolReaproveitaveis->shift();
        } elseif ($poolReaproveitaveis === null && $this->possuiCicloUnico()) {
            $candidatos = MovimentacaoFinanceira::where('contrato_id', $this->id)
                ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
                ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
                ->whereNull('contrato_parcela_id')
                ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
                ->get();

            foreach ($candidatos as $cand) {
                if (! $cand->data_competencia || ! $this->deveGerarFaturamentoNoMes($cand->data_competencia)) {
                    $reutilizavel = $cand;
                    break;
                }
            }
        }

        if ($reutilizavel) {
            $reutilizavel->contrato_parcela_id = null;
            $reutilizavel->cliente_id = $this->cliente_id;
            $reutilizavel->categoria = $categoria;
            $reutilizavel->descricao = $descricao;
            $reutilizavel->valor = (float) $this->valor_total;
            $reutilizavel->data_competencia = $dataCompetencia;
            $reutilizavel->data_vencimento = $dataVencimento;
            $reutilizavel->data_pagamento = null;
            $reutilizavel->status = MovimentacaoFinanceira::STATUS_PENDENTE;
            $reutilizavel->save();

            return $reutilizavel;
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

    protected function sincronizarParcelasNoMes(Carbon $mesRef, ?Collection $poolReaproveitaveis = null): ?MovimentacaoFinanceira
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

        // Remove lançamentos automáticos pendentes do mês que não pertencem mais às parcelas deste mês (preservando pool para reuso)
        $queryLimpeza = MovimentacaoFinanceira::where('contrato_id', $this->id)
            ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
            ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
            ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
            ->whereBetween('data_competencia', [$inicioMes->toDateString(), $fimMes->toDateString()])
            ->where(function ($q) use ($parcelaIdsMes) {
                $q->whereNull('contrato_parcela_id');
                if (! empty($parcelaIdsMes)) {
                    $q->orWhereNotIn('contrato_parcela_id', $parcelaIdsMes);
                }
            });

        if ($poolReaproveitaveis && $poolReaproveitaveis->isNotEmpty()) {
            $queryLimpeza->whereNotIn('id', $poolReaproveitaveis->pluck('id')->all());
        }

        $queryLimpeza->delete();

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
            } elseif ($poolReaproveitaveis && $poolReaproveitaveis->isNotEmpty()) {
                $mov = $poolReaproveitaveis->shift();
                $mov->contrato_parcela_id = $parcela->id;
                $mov->cliente_id = $this->cliente_id;
                $mov->categoria = 'parcela_contrato';
                $mov->descricao = $descricao;
                $mov->valor = (float) $parcela->valor;
                $mov->data_competencia = $dataParcela;
                $mov->data_vencimento = $dataParcela;
                $mov->data_pagamento = null;
                $mov->status = MovimentacaoFinanceira::STATUS_PENDENTE;
                $mov->save();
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

    public function reconciliarMovimentacoesFinanceiras(bool $reabrirSePago = false): void
    {
        $this->load(['parcelas']);

        if ($reabrirSePago && $this->estaAtivo() && ! $this->ehParcelado()) {
            MovimentacaoFinanceira::where('contrato_id', $this->id)
                ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
                ->where('status', MovimentacaoFinanceira::STATUS_PAGO)
                ->whereNull('contrato_parcela_id')
                ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
                ->update([
                    'status' => MovimentacaoFinanceira::STATUS_PENDENTE,
                    'data_pagamento' => null,
                ]);
        }

        $pendentes = MovimentacaoFinanceira::where('contrato_id', $this->id)
            ->where('tipo', MovimentacaoFinanceira::TIPO_RECEITA)
            ->where('status', MovimentacaoFinanceira::STATUS_PENDENTE)
            ->whereIn('categoria', self::CATEGORIAS_RECEITA_AUTOMATICA)
            ->orderBy('id')
            ->get();

        if (! $this->estaAtivo()) {
            foreach ($pendentes as $mov) {
                $mov->delete();
            }

            return;
        }

        if ($this->ehParcelado()) {
            $parcelasPorId = $this->parcelas->keyBy('id');
            $poolReaproveitaveis = collect();

            foreach ($pendentes as $mov) {
                $parcela = $mov->contrato_parcela_id ? $parcelasPorId->get($mov->contrato_parcela_id) : null;
                if (! $parcela || ! $mov->data_competencia || $mov->data_competencia->format('Y-m') !== $parcela->data_vencimento->format('Y-m')) {
                    // Desvincula temporariamente da parcela antiga para evitar colisão de unique index ao reaproveitar
                    if ($mov->contrato_parcela_id !== null) {
                        $mov->contrato_parcela_id = null;
                        $mov->save();
                    }
                    $poolReaproveitaveis->push($mov);
                }
            }

            $mesesParcelas = $this->parcelas
                ->map(fn (ContratoParcela $p) => $p->data_vencimento->format('Y-m'))
                ->unique()
                ->values();

            foreach ($mesesParcelas as $mesStr) {
                $this->sincronizarMovimentacaoMes($mesStr, $poolReaproveitaveis);
            }

            foreach ($poolReaproveitaveis as $sobra) {
                $sobra->delete();
            }

            return;
        }

        $mesesJaPreenchidos = [];
        $poolReaproveitaveis = collect();

        foreach ($pendentes as $mov) {
            $mesMov = $mov->data_competencia?->format('Y-m');
            if ($mov->contrato_parcela_id === null
                && $mesMov
                && $this->deveGerarFaturamentoNoMes($mov->data_competencia)
                && ! isset($mesesJaPreenchidos[$mesMov])) {
                $mesesJaPreenchidos[$mesMov] = true;
            } else {
                if ($mov->contrato_parcela_id !== null) {
                    $mov->contrato_parcela_id = null;
                    $mov->save();
                }
                $poolReaproveitaveis->push($mov);
            }
        }

        $mesesAlvo = collect();
        if ($this->data_inicio) {
            $mesesAlvo->push($this->data_inicio->format('Y-m'));
            if ($this->regraRecebimentoEfetiva() !== self::REGRA_RECEBIMENTO_INICIO) {
                $mesesAlvo->push($this->data_inicio->copy()->addMonthNoOverflow()->format('Y-m'));
            }
        }
        if ($this->ehCobrancaUnica() && ($dataUnica = $this->calcularDataVencimentoUnica())) {
            $mesesAlvo->push($dataUnica->format('Y-m'));
        }
        if ($this->data_fim) {
            $mesesAlvo->push($this->data_fim->format('Y-m'));
            if ($this->regraRecebimentoEfetiva() === self::REGRA_RECEBIMENTO_DIAS_TERMINO && $this->prazo_recebimento_dias) {
                $mesesAlvo->push($this->data_fim->copy()->addDays((int) $this->prazo_recebimento_dias)->format('Y-m'));
            }
        }
        if ($this->data_recebimento_prevista) {
            $mesesAlvo->push($this->data_recebimento_prevista->format('Y-m'));
        }
        $mesesAlvo->push(now()->format('Y-m'));

        foreach ($mesesAlvo->unique()->sort()->values() as $mesStr) {
            $this->sincronizarMovimentacaoMes($mesStr, $poolReaproveitaveis);
        }

        foreach ($poolReaproveitaveis as $sobra) {
            $sobra->delete();
        }
    }

    public static function sincronizarContratosAtivosNoMes(string|Carbon $mes): void
    {
        $mesRef = is_string($mes)
            ? Carbon::parse($mes.(strlen($mes) === 7 ? '-01' : ''))
            : $mes->copy();

        $inicioMes = $mesRef->copy()->startOfMonth();
        $fimMes = $mesRef->copy()->endOfMonth();

        $contratos = self::with(['cliente', 'parcelas'])
            ->candidatosFaturamentoNoPeriodo($inicioMes, $fimMes)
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
