<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ContratoParcela extends Model
{
    protected $table = 'contrato_parcelas';

    protected $fillable = [
        'contrato_id',
        'numero_parcela',
        'descricao',
        'valor',
        'data_vencimento',
    ];

    protected function casts(): array
    {
        return [
            'numero_parcela' => 'integer',
            'valor' => 'decimal:2',
            'data_vencimento' => 'date',
        ];
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function movimentacao(): HasOne
    {
        return $this->hasOne(MovimentacaoFinanceira::class, 'contrato_parcela_id');
    }

    public function estaPaga(): bool
    {
        if ($this->relationLoaded('movimentacao')) {
            return $this->movimentacao?->status === MovimentacaoFinanceira::STATUS_PAGO;
        }

        return $this->movimentacao()->where('status', MovimentacaoFinanceira::STATUS_PAGO)->exists();
    }
}
