<?php

namespace App\Notifications;

use App\Models\Compra;
use App\Models\Evento;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Notificación local: se guarda en la tabla notifications y se muestra en "Compras realizadas".
// No se usa el canal de correo (RF-11).
class CompraRealizada extends Notification
{
    use Queueable;

    public function __construct(private Compra $compra, private Evento $evento)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'compra_id' => $this->compra->id,
            'mensaje' => "Compra confirmada para {$this->evento->nombre}. Total: $" . number_format($this->compra->total, 2),
        ];
    }
}
