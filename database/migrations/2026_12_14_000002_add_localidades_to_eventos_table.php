<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Nombre y precio por localidad, definidos por el administrador para cada evento.
    // Si una localidad no tiene valor aquí, se usan los de config/recintos.php.
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $tabla) {
            $tabla->json('localidades')->nullable()->after('imagen_url');
        });
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $tabla) {
            $tabla->dropColumn('localidades');
        });
    }
};
