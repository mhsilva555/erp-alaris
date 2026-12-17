<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ContaPagar;
use App\Models\MeioPagamento;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContaPagarController extends Controller
{
    public function index(Request $request): View
    {
        $this->autorizar('contas_pagar.ver');

        $tipo = $request->get('tipo'); // receita, despesa, null
        $status = $request->get('status'); // pendente, pago, cancelado, null
        $categoria = $request->get('categoria');
        $meioPagamentoId = $request->get('meio_pagamento_id');
        $situacaoVencimento = $request->get('situacao_vencimento'); // vencidas, vence_hoje, a_vencer, null
        $campoData = $request->get('campo_data', 'vencimento'); // vencimento | competencia
        if (! in_array($campoData, ['vencimento', 'competencia'], true)) {
            $campoData = 'vencimento';
        }
        $busca = trim((string) $request->get('busca', ''));
        $todosMeses = $request->boolean('todos_meses');
        $mes = (string) $request->get('mes', now()->format('Y-m'));

        try {
            $dataReferencia = Carbon::parse($mes.'-01');
            $mes = $dataReferencia->format('Y-m');
        } catch (\Throwable) {
            $dataReferencia = now();
            $mes = $dataReferencia->format('Y-m');
        }

        $inicioMes = $dataReferencia->copy()->startOfMonth()->toDateString();
        $fimMes = $dataReferencia->copy()->endOfMonth()->toDateString();
        $colunaData = $campoData === 'competencia' ? 'data_competencia' : 'data_vencimento';

        $query = ContaPagar::with('meioPagamento');

        if ($tipo && in_array($tipo, [ContaPagar::TIPO_RECEITA, ContaPagar::TIPO_DESPESA], true)) {
            $query->where('tipo', $tipo);
        } else {
            $tipo = null;
        }

        if ($status && in_array($status, [ContaPagar::STATUS_PENDENTE, ContaPagar::STATUS_PAGO, ContaPagar::STATUS_CANCELADO], true)) {
            $query->where('status', $status);
        } else {
            $status = null;
        }

        if ($categoria) {
            $query->where('categoria', $categoria);
        }

        if ($meioPagamentoId) {
            $query->where('meio_pagamento_id', $meioPagamentoId);
        }

        if ($situacaoVencimento === 'vencidas') {
            $query->vencidas();
        } elseif ($situacaoVencimento === 'vence_hoje') {
            $query->venceHoje();
        } elseif ($situacaoVencimento === 'a_vencer') {
            $query->aVencer();
        } else {
            $situacaoVencimento = null;
        }

        if ($busca !== '') {
            $query->where(function ($q) use ($busca) {
                $q->where('descricao', 'like', "%{$busca}%")
                    ->orWhere('categoria', 'like', "%{$busca}%")
                    ->orWhere('fornecedor_favorecido', 'like', "%{$busca}%")
                    ->orWhere('numero_documento', 'like', "%{$busca}%")
                    ->orWhere('observacoes', 'like', "%{$busca}%");
            });
        }

        if (! $todosMeses) {
            $query->whereDate($colunaData, '>=', $inicioMes)
                ->whereDate($colunaData, '<=', $fimMes);
        }

        $temFiltroAtivo = (bool) (
            $tipo
            || $status
            || $categoria
            || $meioPagamentoId
            || $situacaoVencimento
            || $busca !== ''
            || $todosMeses
            || $campoData === 'competencia'
        );

        $resumoFiltrado = null;
        if ($temFiltroAtivo) {
            $receitasFiltradas = (float) (clone $query)->where('tipo', ContaPagar::TIPO_RECEITA)->sum('valor');
            $despesasFiltradas = (float) (clone $query)->where('tipo', ContaPagar::TIPO_DESPESA)->sum('valor');
            $resumoFiltrado = [
                'receitas' => $receitasFiltradas,
                'despesas' => $despesasFiltradas,
                'saldo' => $receitasFiltradas - $despesasFiltradas,
            ];
        }

        $orderQuery = clone $query;
        if (in_array($situacaoVencimento, ['vencidas', 'vence_hoje', 'a_vencer'], true)) {
            $orderQuery->orderBy('data_vencimento')->orderBy('id');
        } else {
            $orderQuery->orderByDesc($colunaData)->orderByDesc('id');
        }

        $contas = $orderQuery->paginate(20)->withQueryString();

        // Totais KPI do mês selecionado (ou conforme eixo de data selecionado)
        $baseMes = ContaPagar::query()
            ->whereDate($colunaData, '>=', $inicioMes)
            ->whereDate($colunaData, '<=', $fimMes);

        $receitasPagas = (float) (clone $baseMes)->receitas()->pagas()->sum('valor');
        $receitasPendentes = (float) (clone $baseMes)->receitas()->pendentes()->sum('valor');
        $despesasPagas = (float) (clone $baseMes)->despesas()->pagas()->sum('valor');
        $despesasPendentes = (float) (clone $baseMes)->despesas()->pendentes()->sum('valor');

        $saldoRealizado = $receitasPagas - $despesasPagas;
        $saldoProjetado = ($receitasPagas + $receitasPendentes) - ($despesasPagas + $despesasPendentes);

        // Indicadores globais de vencimento (independente do mês visualizado, para não ocultar boletos atrasados)
        $hoje = now()->toDateString();
        $em7Dias = now()->addDays(7)->toDateString();

        $vencidasQtd = ContaPagar::vencidas()->count();
        $vencidasValor = (float) ContaPagar::vencidas()->sum('valor');
        $despesasVencidasQtd = ContaPagar::despesas()->vencidas()->count();
        $despesasVencidasValor = (float) ContaPagar::despesas()->vencidas()->sum('valor');

        $venceHojeQtd = ContaPagar::venceHoje()->count();
        $venceHojeValor = (float) ContaPagar::venceHoje()->sum('valor');

        $proximos7DiasQtd = ContaPagar::pendentes()
            ->whereDate('data_vencimento', '>=', $hoje)
            ->whereDate('data_vencimento', '<=', $em7Dias)
            ->count();
        $proximos7DiasValor = (float) ContaPagar::pendentes()
            ->whereDate('data_vencimento', '>=', $hoje)
            ->whereDate('data_vencimento', '<=', $em7Dias)
            ->sum('valor');

        $meiosPagamento = MeioPagamento::ativos()->orderBy('nome')->get();
        $categoriasAgrupadas = ContaPagar::categoriasAgrupadas();
        $categoriasMap = ContaPagar::categoriasMap();

        $categoriasBanco = ContaPagar::query()
            ->select('categoria')
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria')
            ->all();

        $categoriasFiltro = $categoriasMap;
        foreach ($categoriasBanco as $catBanco) {
            if ($catBanco && ! isset($categoriasFiltro[$catBanco])) {
                $categoriasFiltro[$catBanco] = $catBanco;
            }
        }

        return view('contas_pagar.index', compact(
            'contas',
            'mes',
            'tipo',
            'status',
            'categoria',
            'meioPagamentoId',
            'situacaoVencimento',
            'campoData',
            'busca',
            'todosMeses',
            'temFiltroAtivo',
            'resumoFiltrado',
            'receitasPagas',
            'receitasPendentes',
            'despesasPagas',
            'despesasPendentes',
            'saldoRealizado',
            'saldoProjetado',
            'vencidasQtd',
            'vencidasValor',
            'despesasVencidasQtd',
            'despesasVencidasValor',
            'venceHojeQtd',
            'venceHojeValor',
            'proximos7DiasQtd',
            'proximos7DiasValor',
            'meiosPagamento',
            'categoriasAgrupadas',
            'categoriasMap',
            'categoriasFiltro'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->autorizar('contas_pagar.criar');

        $validated = $request->validate([
            'tipo' => 'required|in:receita,despesa',
            'categoria' => 'required|string|max:80',
            'categoria_personalizada' => 'nullable|string|max:80|required_if:categoria,__custom__',
            'descricao' => 'required|string|max:255',
            'fornecedor_favorecido' => 'nullable|string|max:150',
            'numero_documento' => 'nullable|string|max:120',
            'meio_pagamento_id' => 'nullable|exists:meios_pagamento,id',
            'valor' => 'required|numeric|min:0.01',
            'data_competencia' => 'required|date',
            'data_vencimento' => 'nullable|date',
            'data_pagamento' => 'nullable|date',
            'status' => 'required|in:pendente,pago,cancelado',
            'ja_contabilizado_dre' => 'nullable|boolean',
            'tipo_lancamento' => 'nullable|in:unico,parcelado,recorrente',
            'total_parcelas' => 'nullable|integer|min:2|max:120|required_if:tipo_lancamento,parcelado|required_if:tipo_lancamento,recorrente',
            'modo_valor_parcelado' => 'nullable|in:dividir,repetir',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        $categoriaFinal = $this->resolverCategoria(
            $validated['categoria'],
            $validated['categoria_personalizada'] ?? null
        );

        $tipoLancamento = $validated['tipo_lancamento'] ?? ContaPagar::LANCAMENTO_UNICO;
        $dataCompetenciaBase = Carbon::parse($validated['data_competencia']);
        $dataVencimentoBase = ! empty($validated['data_vencimento'])
            ? Carbon::parse($validated['data_vencimento'])
            : $dataCompetenciaBase->copy();

        $fornecedor = $this->limparTexto($validated['fornecedor_favorecido'] ?? null);
        $numeroDocumento = $this->limparTexto($validated['numero_documento'] ?? null);
        $observacoes = $this->limparTexto($validated['observacoes'] ?? null);
        $jaContabilizadoDre = $this->resolverJaContabilizadoDre($request, $categoriaFinal);

        if ($tipoLancamento === ContaPagar::LANCAMENTO_UNICO) {
            $dataPagamento = null;
            if ($validated['status'] === ContaPagar::STATUS_PAGO) {
                $dataPagamento = ! empty($validated['data_pagamento'])
                    ? $validated['data_pagamento']
                    : $dataCompetenciaBase->toDateString();
            }

            ContaPagar::create([
                'meio_pagamento_id' => $validated['meio_pagamento_id'] ?? null,
                'tipo' => $validated['tipo'],
                'categoria' => $categoriaFinal,
                'descricao' => trim($validated['descricao']),
                'fornecedor_favorecido' => $fornecedor,
                'numero_documento' => $numeroDocumento,
                'valor' => round((float) $validated['valor'], 2),
                'data_competencia' => $dataCompetenciaBase->toDateString(),
                'data_vencimento' => $dataVencimentoBase->toDateString(),
                'data_pagamento' => $dataPagamento,
                'status' => $validated['status'],
                'ja_contabilizado_dre' => $jaContabilizadoDre,
                'tipo_lancamento' => ContaPagar::LANCAMENTO_UNICO,
                'observacoes' => $observacoes,
            ]);

            return redirect()->route('contas-pagar.index', ['mes' => $dataVencimentoBase->format('Y-m')])
                ->with('sucesso', 'Lançamento cadastrado em Contas a Pagar com sucesso.');
        }

        $totalParcelas = (int) ($validated['total_parcelas'] ?? 2);
        $modoValor = $tipoLancamento === ContaPagar::LANCAMENTO_RECORRENTE
            ? 'repetir'
            : ($validated['modo_valor_parcelado'] ?? 'dividir');

        $valorInformado = round((float) $validated['valor'], 2);
        $totalCentavos = (int) round($valorInformado * 100);

        if ($modoValor === 'dividir' && $totalCentavos < $totalParcelas) {
            throw ValidationException::withMessages([
                'valor' => 'O valor total dividido pelo número de parcelas deve resultar em pelo menos R$ 0,01 por parcela.',
            ]);
        }

        $baseCentavos = $modoValor === 'dividir' ? intdiv($totalCentavos, $totalParcelas) : $totalCentavos;
        $restoCentavos = $modoValor === 'dividir' ? ($totalCentavos - ($baseCentavos * $totalParcelas)) : 0;
        $grupoId = (string) Str::uuid();
        $descricaoBase = trim($validated['descricao']);

        DB::transaction(function () use (
            $validated,
            $categoriaFinal,
            $tipoLancamento,
            $dataCompetenciaBase,
            $dataVencimentoBase,
            $fornecedor,
            $numeroDocumento,
            $observacoes,
            $jaContabilizadoDre,
            $totalParcelas,
            $modoValor,
            $baseCentavos,
            $restoCentavos,
            $grupoId,
            $descricaoBase
        ) {
            for ($i = 1; $i <= $totalParcelas; $i++) {
                $offset = $i - 1;
                $compParcela = $this->adicionarMesesSeguro($dataCompetenciaBase, $offset);
                $vencParcela = $this->adicionarMesesSeguro($dataVencimentoBase, $offset);

                $centavosParcela = $modoValor === 'dividir'
                    ? $baseCentavos + ($i <= $restoCentavos ? 1 : 0)
                    : $baseCentavos;

                $statusParcela = $i === 1 ? $validated['status'] : ContaPagar::STATUS_PENDENTE;
                $dataPagamentoParcela = null;
                if ($statusParcela === ContaPagar::STATUS_PAGO) {
                    $dataPagamentoParcela = ! empty($validated['data_pagamento'])
                        ? $validated['data_pagamento']
                        : $compParcela->toDateString();
                }

                ContaPagar::create([
                    'meio_pagamento_id' => $validated['meio_pagamento_id'] ?? null,
                    'tipo' => $validated['tipo'],
                    'categoria' => $categoriaFinal,
                    'descricao' => "{$descricaoBase} ({$i}/{$totalParcelas})",
                    'fornecedor_favorecido' => $fornecedor,
                    'numero_documento' => $numeroDocumento,
                    'valor' => round($centavosParcela / 100, 2),
                    'data_competencia' => $compParcela->toDateString(),
                    'data_vencimento' => $vencParcela->toDateString(),
                    'data_pagamento' => $dataPagamentoParcela,
                    'status' => $statusParcela,
                    'ja_contabilizado_dre' => $jaContabilizadoDre,
                    'tipo_lancamento' => $tipoLancamento,
                    'grupo_recorrencia_id' => $grupoId,
                    'parcela_atual' => $i,
                    'total_parcelas' => $totalParcelas,
                    'observacoes' => $observacoes,
                ]);
            }
        });

        $labelModo = $tipoLancamento === ContaPagar::LANCAMENTO_RECORRENTE ? 'recorrentes' : 'parcelados';

        return redirect()->route('contas-pagar.index', ['mes' => $dataVencimentoBase->format('Y-m')])
            ->with('sucesso', "{$totalParcelas} lançamentos {$labelModo} gerados com sucesso em Contas a Pagar.");
    }

    public function update(Request $request, ContaPagar $contaPagar): RedirectResponse
    {
        $this->autorizar('contas_pagar.editar');

        $validated = $request->validate([
            'tipo' => 'required|in:receita,despesa',
            'categoria' => 'required|string|max:80',
            'categoria_personalizada' => 'nullable|string|max:80|required_if:categoria,__custom__',
            'descricao' => 'required|string|max:255',
            'fornecedor_favorecido' => 'nullable|string|max:150',
            'numero_documento' => 'nullable|string|max:120',
            'meio_pagamento_id' => 'nullable|exists:meios_pagamento,id',
            'valor' => 'required|numeric|min:0.01',
            'data_competencia' => 'required|date',
            'data_vencimento' => 'nullable|date',
            'data_pagamento' => 'nullable|date',
            'status' => 'required|in:pendente,pago,cancelado',
            'ja_contabilizado_dre' => 'nullable|boolean',
            'observacoes' => 'nullable|string|max:2000',
            'aplicar_grupo_pendentes' => 'nullable|boolean',
        ]);

        $categoriaFinal = $this->resolverCategoria(
            $validated['categoria'],
            $validated['categoria_personalizada'] ?? null
        );

        $dataCompetencia = Carbon::parse($validated['data_competencia'])->toDateString();
        $dataVencimento = ! empty($validated['data_vencimento'])
            ? Carbon::parse($validated['data_vencimento'])->toDateString()
            : $dataCompetencia;

        $dataPagamento = $contaPagar->data_pagamento?->toDateString();
        if ($validated['status'] === ContaPagar::STATUS_PAGO) {
            $dataPagamento = ! empty($validated['data_pagamento'])
                ? $validated['data_pagamento']
                : ($dataPagamento ?: now()->toDateString());
        } elseif ($validated['status'] === ContaPagar::STATUS_PENDENTE) {
            $dataPagamento = null;
        }

        $fornecedor = $this->limparTexto($validated['fornecedor_favorecido'] ?? null);
        $numeroDocumento = $this->limparTexto($validated['numero_documento'] ?? null);
        $observacoes = $this->limparTexto($validated['observacoes'] ?? null);
        $valor = round((float) $validated['valor'], 2);
        $jaContabilizadoDre = ($request->boolean('ja_contabilizado_dre_presente') || $request->exists('ja_contabilizado_dre'))
            ? $request->boolean('ja_contabilizado_dre')
            : (bool) $contaPagar->ja_contabilizado_dre;

        DB::transaction(function () use (
            $contaPagar,
            $request,
            $validated,
            $categoriaFinal,
            $dataCompetencia,
            $dataVencimento,
            $dataPagamento,
            $fornecedor,
            $numeroDocumento,
            $observacoes,
            $valor,
            $jaContabilizadoDre
        ) {
            $contaPagar->update([
                'meio_pagamento_id' => $validated['meio_pagamento_id'] ?? null,
                'tipo' => $validated['tipo'],
                'categoria' => $categoriaFinal,
                'descricao' => trim($validated['descricao']),
                'fornecedor_favorecido' => $fornecedor,
                'numero_documento' => $numeroDocumento,
                'valor' => $valor,
                'data_competencia' => $dataCompetencia,
                'data_vencimento' => $dataVencimento,
                'data_pagamento' => $dataPagamento,
                'status' => $validated['status'],
                'ja_contabilizado_dre' => $jaContabilizadoDre,
                'observacoes' => $observacoes,
            ]);

            if ($request->boolean('aplicar_grupo_pendentes') && $contaPagar->grupo_recorrencia_id) {
                ContaPagar::where('grupo_recorrencia_id', $contaPagar->grupo_recorrencia_id)
                    ->where('id', '!=', $contaPagar->id)
                    ->where('status', ContaPagar::STATUS_PENDENTE)
                    ->update([
                        'meio_pagamento_id' => $validated['meio_pagamento_id'] ?? null,
                        'tipo' => $validated['tipo'],
                        'categoria' => $categoriaFinal,
                        'fornecedor_favorecido' => $fornecedor,
                        'valor' => $valor,
                        'ja_contabilizado_dre' => $jaContabilizadoDre,
                        'observacoes' => $observacoes,
                    ]);
            }
        });

        return back()->with('sucesso', 'Lançamento atualizado com sucesso.');
    }

    public function updateStatus(Request $request, ContaPagar $contaPagar): RedirectResponse
    {
        $this->autorizar('contas_pagar.alterar_status');

        $validated = $request->validate([
            'status' => 'required|in:pendente,pago,cancelado',
        ]);

        $contaPagar->status = $validated['status'];
        if ($validated['status'] === ContaPagar::STATUS_PAGO && empty($contaPagar->data_pagamento)) {
            $contaPagar->data_pagamento = now()->toDateString();
        } elseif ($validated['status'] === ContaPagar::STATUS_PENDENTE) {
            $contaPagar->data_pagamento = null;
        }
        $contaPagar->save();

        return back()->with('sucesso', 'Status da conta atualizado com sucesso.');
    }

    public function destroy(ContaPagar $contaPagar): RedirectResponse
    {
        $this->autorizar('contas_pagar.deletar');

        $contaPagar->delete();

        return back()->with('sucesso', 'Lançamento removido de Contas a Pagar.');
    }

    public function acoesEmMassa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'acao' => 'required|in:liquidar,reabrir,excluir',
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:contas_pagar,id',
        ]);

        $acao = $validated['acao'];
        $ids = $validated['ids'];

        if (in_array($acao, ['liquidar', 'reabrir'], true)) {
            $this->autorizar('contas_pagar.alterar_status');
        } elseif ($acao === 'excluir') {
            $this->autorizar('contas_pagar.deletar');
        }

        DB::transaction(function () use ($acao, $ids) {
            if ($acao === 'liquidar') {
                $itens = ContaPagar::whereIn('id', $ids)->get();
                foreach ($itens as $item) {
                    $item->status = ContaPagar::STATUS_PAGO;
                    if (empty($item->data_pagamento)) {
                        $item->data_pagamento = now()->toDateString();
                    }
                    $item->save();
                }
            } elseif ($acao === 'reabrir') {
                ContaPagar::whereIn('id', $ids)->update([
                    'status' => ContaPagar::STATUS_PENDENTE,
                    'data_pagamento' => null,
                ]);
            } elseif ($acao === 'excluir') {
                ContaPagar::whereIn('id', $ids)->delete();
            }
        });

        $mensagens = [
            'liquidar' => count($ids).' lançamento(s) liquidado(s) com sucesso.',
            'reabrir' => count($ids).' lançamento(s) reaberto(s) com sucesso.',
            'excluir' => count($ids).' lançamento(s) excluído(s) com sucesso.',
        ];

        return back()->with('sucesso', $mensagens[$acao] ?? 'Ação em massa executada com sucesso.');
    }

    private function resolverCategoria(string $categoria, ?string $categoriaPersonalizada): string
    {
        if ($categoria === '__custom__') {
            $custom = trim((string) $categoriaPersonalizada);
            if ($custom === '') {
                throw ValidationException::withMessages([
                    'categoria_personalizada' => 'Informe o nome da categoria personalizada.',
                ]);
            }

            return $custom;
        }

        return trim($categoria);
    }

    private function resolverJaContabilizadoDre(Request $request, string $categoriaFinal): bool
    {
        if ($request->boolean('ja_contabilizado_dre_presente') || $request->exists('ja_contabilizado_dre')) {
            return $request->boolean('ja_contabilizado_dre');
        }

        return in_array($categoriaFinal, ContaPagar::CATEGORIAS_JA_APURADAS_NF, true);
    }

    private function limparTexto(?string $texto): ?string
    {
        $limpo = trim((string) $texto);

        return $limpo === '' ? null : $limpo;
    }

    private function adicionarMesesSeguro(Carbon $dataBase, int $meses): Carbon
    {
        $mesDestino = $dataBase->copy()->startOfMonth()->addMonthsNoOverflow($meses);
        $diaSeguro = min($dataBase->day, $mesDestino->daysInMonth);

        return $mesDestino->setDay($diaSeguro);
    }

    private function autorizar(string $permissao): void
    {
        $user = auth()->user();
        if (! $user || ! $user->temPermissao($permissao)) {
            abort(403, "Acesso não autorizado. Seu perfil não possui a permissão: {$permissao}.");
        }
    }
}
