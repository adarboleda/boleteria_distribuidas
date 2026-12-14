{{-- Tabla de localidades de un escenario: nombre visible y precio. $clave es el escenario; $valores son los
     nombres y precios ya guardados del evento (vacío al crear). --}}
<div class="localidades" data-recinto="{{ $clave }}" @if($oculto) hidden @endif>
    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr style="text-align:left; font-size:13px; color:var(--texto-suave);">
                <th style="padding:4px 6px 4px 0; font-weight:600;">Localidad</th>
                <th style="padding:4px 6px; font-weight:600;">Nombre que verá el cliente</th>
                <th style="padding:4px 0 4px 6px; font-weight:600;">Precio $</th>
            </tr>
        </thead>
        <tbody>
            @foreach(config("recintos.{$clave}.localidades") as $llave => $base)
                @php
                    $i = $loop->index;
                    $nombre = old("localidades.{$clave}.{$i}.nombre", $valores[$llave]['nombre'] ?? $llave);
                    $precio = old("localidades.{$clave}.{$i}.precio", $valores[$llave]['precio'] ?? number_format($base['precio'], 2, '.', ''));
                @endphp
                <tr>
                    <td style="padding:6px 6px 6px 0; color:var(--texto-suave); font-size:14px;">
                        {{ $llave }}
                        <input type="hidden" name="localidades[{{ $clave }}][{{ $i }}][clave]" value="{{ $llave }}">
                    </td>
                    <td style="padding:4px 6px;">
                        <input type="text" name="localidades[{{ $clave }}][{{ $i }}][nombre]" value="{{ $nombre }}" maxlength="40" aria-label="Nombre de {{ $llave }}">
                    </td>
                    <td style="padding:4px 0 4px 6px;">
                        <input type="number" name="localidades[{{ $clave }}][{{ $i }}][precio]" value="{{ $precio }}" min="0" max="10000" step="0.01" aria-label="Precio de {{ $llave }}" style="width:110px;">
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
