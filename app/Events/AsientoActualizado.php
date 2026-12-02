<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// Se envía por WebSocket (Reverb) cada vez que cambia el estado de un asiento.
class AsientoActualizado implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $eventoId,
        public int $asientoId,
        public string $estado,
    ) {
    }

    public function broadcastOn(): Channel
    {
        // Un canal por evento: quien mira el evento 1 solo recibe cambios del evento 1.
        return new Channel('evento.' . $this->eventoId);
    }
}
