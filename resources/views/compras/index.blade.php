@extends('layouts.app')

@section('titulo', 'Compras realizadas')

@section('contenido')
    <h1>Compras realizadas</h1>

    <h2>Mis compras</h2>
    @forelse($compras as $compra)
        <article style="background:#fff; border-radius:8px; padding:16px; margin-bottom:14px;">
            <h3 style="font-family:var(--display); font-size:24px; margin:0 0 6px;">{{ $compra->evento->nombre }}</h3>
            <p style="margin:0 0 6px;">{{ $compra->evento->inicia_en->format('d/m/Y · H:i') }} · Estado: <strong>{{ $compra->estado }}</strong></p>
            <p style="margin:0 0 6px;">
                Subtotal ${{ number_format($compra->subtotal, 2) }}
                @if($compra->descuento > 0)
                    · Descuento −${{ number_format($compra->descuento, 2) }}
                @endif
                · IVA ${{ number_format($compra->iva, 2) }} ·
                <strong>Total ${{ number_format($compra->total, 2) }}</strong>
            </p>
            <p style="margin:0 0 12px; color:var(--texto-suave);">
                Boletos: {{ $compra->asientos->map(fn ($a) => $a->codigo() . ' (' . $a->codigo_boleto . ')')->implode(', ') }}
            </p>
            @if($compra->estado === 'confirmada' && $compra->evento->inicia_en->isFuture())
                <form method="POST" action="/compras/{{ $compra->id }}/cancelar">
                    @csrf
                    <button class="boton secundario" type="submit">Cancelar compra</button>
                </form>
            @endif
        </article>
    @empty
        <p>Todavía no tienes compras.</p>
    @endforelse

    <h2 style="margin-top:28px;">Notificaciones</h2>
    @forelse($notificaciones as $notificacion)
        <div style="background:#fff; border-radius:8px; padding:12px 16px; margin-bottom:10px;">
            {{ $notificacion->data['mensaje'] ?? 'Notificación' }}
            <span style="color:var(--texto-suave); font-size:14px;"> · {{ $notificacion->created_at->format('d/m/Y H:i') }}</span>
        </div>
    @empty
        <p>No tienes notificaciones.</p>
    @endforelse
@endsection
