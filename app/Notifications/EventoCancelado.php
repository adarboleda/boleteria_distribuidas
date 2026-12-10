<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Aviso local cuando el administrador elimina un evento. Si la persona había pagado,
// se registra la devolución del total; si solo tenía asientos reservados, se liberan.
// No se envía correo (RF-11).
class EventoCancelado extends Notification
{
    use Queueable;

    public function __construct(
        private string $nombreEvento,
        private ?float $devolucion = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $mensaje = "El evento {$this->nombreEvento} fue cancelado. ";
        $mensaje .= $this->devolucion !== null
            ? 'Se registró la devolución de $' . number_format($this->devolucion, 2) . ' de tu compra.'
            : 'Tus asientos reservados se liberaron.';

        return [
            'evento' => $this->nombreEvento,
            'devolucion' => $this->devolucion,
            'mensaje' => $mensaje,
        ];
    }
}
