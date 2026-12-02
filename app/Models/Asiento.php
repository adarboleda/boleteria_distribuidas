<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asiento extends Model
{
    protected $table = 'asientos';

    protected $fillable = [
        'evento_id', 'localidad', 'bloque', 'fila', 'numero', 'precio',
        'estado', 'user_id', 'hold_hasta', 'compra_id', 'codigo_boleto',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'hold_hasta' => 'datetime',
        ];
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    // Texto corto del asiento, por ejemplo "A-F2-5" o "DERECHO-5".
    public function codigo(): string
    {
        return implode('-', array_filter([$this->bloque, $this->fila, $this->numero], fn ($parte) => $parte !== ''));
    }
}
