<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->esAdmin();
    }

    // Si algo no es válido, Laravel responde 422 con los campos con error (RF-18).
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'recinto' => ['required', 'in:estadio_atahualpa,teatro_bolivar'],
            'imagen_url' => ['nullable', 'url', 'max:500'],
            'inicia_en' => ['required', 'date'],
            'termina_en' => ['required', 'date', 'after:inicia_en'],
            'publicado' => ['sometimes', 'boolean'],
        ];
    }
}
