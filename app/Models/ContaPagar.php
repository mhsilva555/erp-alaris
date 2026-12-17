<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContaPagar extends Model
{
    protected $table = 'contas_pagar';

    public const TIPO_RECEITA = 'receita';

    public const TIPO_DESPESA = 'despesa';

    public const STATUS_PENDENTE = 'pendente';

    public const STATUS_PAGO = 'pago';

    public const STATUS_CANCELADO = 'cancelado';

    public const LANCAMENTO_UNICO = 'unico';

    public const LANCAMENTO_PARCELADO = 'parcelado';

    public const LANCAMENTO_RECORRENTE = 'recorrente';

    public const CATEGORIAS_JA_APURADAS_NF = [
        'tributos_nf_faturamento',
    ];

    protected $fillable = [
        'meio_pagamento_id',
        'tipo',
        'categoria',
        'descricao',
        'fornecedor_favorecido',
        'numero_documento',
        'valor',
        'data_competencia',
        'data_vencimento',
        'data_pagamento',
        'status',
        'ja_contabilizado_dre',
        'tipo_lancamento',
        'grupo_recorrencia_id',
        'parcela_atual',
        'total_parcelas',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'data_competencia' => 'date',
            'data_vencimento' => 'date',
            'data_pagamento' => 'date',
            'ja_contabilizado_dre' => 'boolean',
            'parcela_atual' => 'integer',
            'total_parcelas' => 'integer',
        ];
    }

    public function meioPagamento(): BelongsTo
    {
        return $this->belongsTo(MeioPagamento::class, 'meio_pagamento_id');
    }

    /**
     * Categorias estruturadas por tipo (Despesas / Receitas gerais).
     *
     * @return array<string, array<string, string>>
     */
    public static function categoriasAgrupadas(): array
    {
        return [
            self::TIPO_DESPESA => [
                'boletos' => 'Boletos & Faturas',
                'materiais_insumos' => 'Materiais & Insumos',
                'aluguel_condominio' => 'Aluguel & Condomínio',
                'energia_agua_internet' => 'Energia, Água & Internet',
                'tributos_nf_faturamento' => 'Tributos s/ Faturamento NF (DAS / ISS)',
                'impostos_taxas' => 'Impostos, Tributos & Taxas',
                'combustivel_manutencao' => 'Combustível & Manutenção',
                'salarios_prolabore' => 'Salários, Encargos & Pró-labore',
                'servicos_terceiros' => 'Serviços de Terceiros',
                'equipamentos_ferramentas' => 'Equipamentos & Ferramentas',
                'outros_despesas' => 'Outras Despesas',
            ],
            self::TIPO_RECEITA => [
                'outras_receitas' => 'Outras Receitas',
                'reembolsos' => 'Reembolsos & Estornos',
                'rendimentos' => 'Rendimentos & Aplicações',
                'venda_materiais' => 'Venda de Materiais / Avulsos',
                'aportes' => 'Aportes & Transferências',
            ],
        ];
    }

    /**
     * Mapa plano chave => rótulo de todas as categorias conhecidas.
     *
     * @return array<string, string>
     */
    public static function categoriasMap(): array
    {
        $agrupadas = self::categoriasAgrupadas();

        return array_merge($agrupadas[self::TIPO_DESPESA], $agrupadas[self::TIPO_RECEITA]);
    }

    public static function labelCategoria(?string $categoria): string
    {
        if (! $categoria) {
            return 'Sem categoria';
        }

        return self::categoriasMap()[$categoria] ?? $categoria;
    }

    public function scopeReceitas(Builder $query): Builder
    {
        return $query->where('tipo', self::TIPO_RECEITA);
    }

    public function scopeDespesas(Builder $query): Builder
    {
        return $query->where('tipo', self::TIPO_DESPESA);
    }

    public function scopePagas(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PAGO);
    }

    public function scopePendentes(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDENTE);
    }

    public function scopeAtivas(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_CANCELADO);
    }

    public function scopeContabilizaveisDre(Builder $query): Builder
    {
        return $query->where('ja_contabilizado_dre', false);
    }

    public function scopeVencidas(Builder $query, ?Carbon $referencia = null): Builder
    {
        $data = ($referencia ?? now())->toDateString();

        return $query->where('status', self::STATUS_PENDENTE)
            ->whereDate('data_vencimento', '<', $data);
    }

    public function scopeVenceHoje(Builder $query, ?Carbon $referencia = null): Builder
    {
        $data = ($referencia ?? now())->toDateString();

        return $query->where('status', self::STATUS_PENDENTE)
            ->whereDate('data_vencimento', $data);
    }

    public function scopeAVencer(Builder $query, ?Carbon $referencia = null): Builder
    {
        $data = ($referencia ?? now())->toDateString();

        return $query->where('status', self::STATUS_PENDENTE)
            ->whereDate('data_vencimento', '>', $data);
    }

    public function scopeNoPeriodoCompetencia(Builder $query, Carbon|string $inicio, Carbon|string $fim): Builder
    {
        $inicioStr = $inicio instanceof Carbon ? $inicio->toDateString() : Carbon::parse($inicio)->toDateString();
        $fimStr = $fim instanceof Carbon ? $fim->toDateString() : Carbon::parse($fim)->toDateString();

        return $query->whereDate('data_competencia', '>=', $inicioStr)
            ->whereDate('data_competencia', '<=', $fimStr);
    }

    public function scopeNoPeriodoVencimento(Builder $query, Carbon|string $inicio, Carbon|string $fim): Builder
    {
        $inicioStr = $inicio instanceof Carbon ? $inicio->toDateString() : Carbon::parse($inicio)->toDateString();
        $fimStr = $fim instanceof Carbon ? $fim->toDateString() : Carbon::parse($fim)->toDateString();

        return $query->whereDate('data_vencimento', '>=', $inicioStr)
            ->whereDate('data_vencimento', '<=', $fimStr);
    }

    public function estaVencida(): bool
    {
        return $this->status === self::STATUS_PENDENTE
            && $this->data_vencimento !== null
            && $this->data_vencimento->lt(today());
    }

    public function estaVencendoHoje(): bool
    {
        return $this->status === self::STATUS_PENDENTE
            && $this->data_vencimento !== null
            && $this->data_vencimento->isSameDay(today());
    }

    public function diasEmAtraso(): int
    {
        if (! $this->estaVencida() || $this->data_vencimento === null) {
            return 0;
        }

        return (int) $this->data_vencimento->diffInDays(today());
    }

    public function situacaoVencimento(): string
    {
        if ($this->status === self::STATUS_PAGO) {
            return 'pago';
        }

        if ($this->status === self::STATUS_CANCELADO) {
            return 'cancelado';
        }

        if ($this->estaVencida()) {
            return 'vencida';
        }

        if ($this->estaVencendoHoje()) {
            return 'vence_hoje';
        }

        return 'a_vencer';
    }

    public function ehParceladoOuRecorrente(): bool
    {
        return ($this->total_parcelas ?? 0) > 1;
    }

    /**
     * Consolida os lançamentos por competência para integração com o DRE,
     * excluindo registros marcados como já apurados nas NFs de O.S./Contratos
     * para impedir dupla dedução de impostos no Resultado Líquido.
     *
     * @return array<string, mixed>
     */
    public static function resumoParaDre(Carbon|string $inicio, Carbon|string $fim): array
    {
        $inicioCarbon = $inicio instanceof Carbon ? $inicio->copy() : Carbon::parse($inicio);
        $fimCarbon = $fim instanceof Carbon ? $fim->copy() : Carbon::parse($fim);

        $basePeriodo = self::query()
            ->ativas()
            ->contabilizaveisDre()
            ->noPeriodoCompetencia($inicioCarbon, $fimCarbon);

        $despesasCompetencia = (float) (clone $basePeriodo)->despesas()->sum('valor');
        $despesasPagas = (float) (clone $basePeriodo)->despesas()->pagas()->sum('valor');
        $despesasPendentes = (float) (clone $basePeriodo)->despesas()->pendentes()->sum('valor');

        $receitasCompetencia = (float) (clone $basePeriodo)->receitas()->sum('valor');
        $receitasPagas = (float) (clone $basePeriodo)->receitas()->pagas()->sum('valor');
        $receitasPendentes = (float) (clone $basePeriodo)->receitas()->pendentes()->sum('valor');

        $baseExcluidos = self::query()
            ->ativas()
            ->where('ja_contabilizado_dre', true)
            ->noPeriodoCompetencia($inicioCarbon, $fimCarbon);

        $despesasExcluidasDuplicidade = (float) (clone $baseExcluidos)->despesas()->sum('valor');
        $receitasExcluidasDuplicidade = (float) (clone $baseExcluidos)->receitas()->sum('valor');
        $qtdExcluidosDuplicidade = (clone $baseExcluidos)->count();

        $porCategoria = (clone $basePeriodo)
            ->selectRaw('tipo, categoria, SUM(valor) as total, COUNT(*) as quantidade')
            ->groupBy('tipo', 'categoria')
            ->get()
            ->map(fn (self $item) => [
                'tipo' => $item->tipo,
                'categoria' => $item->categoria,
                'rotulo' => self::labelCategoria($item->categoria),
                'total' => round((float) $item->total, 2),
                'quantidade' => (int) $item->quantidade,
            ])
            ->values()
            ->all();

        return [
            'periodo_inicio' => $inicioCarbon->toDateString(),
            'periodo_fim' => $fimCarbon->toDateString(),
            'despesas_competencia' => round($despesasCompetencia, 2),
            'despesas_pagas' => round($despesasPagas, 2),
            'despesas_pendentes' => round($despesasPendentes, 2),
            'receitas_competencia' => round($receitasCompetencia, 2),
            'receitas_pagas' => round($receitasPagas, 2),
            'receitas_pendentes' => round($receitasPendentes, 2),
            'resultado_competencia' => round($receitasCompetencia - $despesasCompetencia, 2),
            'despesas_excluidas_duplicidade' => round($despesasExcluidasDuplicidade, 2),
            'receitas_excluidas_duplicidade' => round($receitasExcluidasDuplicidade, 2),
            'qtd_excluidos_duplicidade' => $qtdExcluidosDuplicidade,
            'por_categoria' => $porCategoria,
        ];
    }
}
