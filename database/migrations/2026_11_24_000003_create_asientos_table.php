<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained()->cascadeOnDelete();
            $table->string('localidad');
            $table->string('bloque');
            $table->string('fila', 10)->default('');   // vacío cuando el bloque tiene una sola fila (palcos)
            $table->unsignedSmallInteger('numero');
            $table->decimal('precio', 8, 2);
            $table->string('estado')->default('libre'); // libre | reservado | vendido
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('hold_hasta')->nullable();
            $table->foreignId('compra_id')->nullable()->constrained()->nullOnDelete();
            $table->string('codigo_boleto')->nullable()->unique();
            $table->timestamps();

            $table->unique(['evento_id', 'localidad', 'bloque', 'fila', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asientos');
    }
};
