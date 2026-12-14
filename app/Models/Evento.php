<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Evento extends Model
{
    protected $fillable = ['nombre', 'recinto', 'imagen_url', 'localidades', 'inicia_en', 'termina_en', 'publicado'];

    protected function casts(): array
    {
        return [
            'inicia_en' => 'datetime',
            'termina_en' => 'datetime',
            'publicado' => 'boolean',
            'localidades' => 'array',
        ];
    }

    // Nombre visible y precio de una localidad: los que puso el administrador, o los de config/recintos.php.
    public function datosLocalidad(string $clave): array
    {
        $base = $this->configRecinto()['localidades'][$clave];
        $propios = $this->localidades[$clave] ?? [];

        return [
            'nombre' => $propios['nombre'] ?? $clave,
            'precio' => (float) ($propios['precio'] ?? $base['precio']),
        ];
    }

    public function asientos(): HasMany
    {
        return $this->hasMany(Asiento::class);
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

    // Datos del escenario (nombre, localidades, bloques) desde config/recintos.php.
    public function configRecinto(): array
    {
        return config("recintos.{$this->recinto}");
    }

    // Eventos publicados que todavía no terminan. Son los que se muestran en el panel.
    public function scopeActivos($query)
    {
        return $query->where('publicado', true)->where('termina_en', '>', now());
    }

    // Eventos del mismo recinto cuyo horario choca con el intervalo dado.
    public function scopeQueSeSolapan($query, string $recinto, $inicio, $fin)
    {
        return $query->where('recinto', $recinto)
            ->where('inicia_en', '<', $fin)
            ->where('termina_en', '>', $inicio);
    }

    // Reúne los asientos por localidad para los controles del mapa.
    public function asientosPorLocalidad(): Collection
    {
        return $this->asientos()->orderBy('localidad')->orderBy('bloque')->orderBy('fila')->orderBy('numero')->get()
            ->groupBy('localidad');
    }
}
