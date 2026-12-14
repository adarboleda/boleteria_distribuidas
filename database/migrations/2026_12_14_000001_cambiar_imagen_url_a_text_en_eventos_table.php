<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Las URLs de imagen de buscadores pasan de 255 caracteres; varchar(255) las rechazaba.
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $tabla) {
            $tabla->text('imagen_url')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $tabla) {
            $tabla->string('imagen_url')->nullable()->change();
        });
    }
};
