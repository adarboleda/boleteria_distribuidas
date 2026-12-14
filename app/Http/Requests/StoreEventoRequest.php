<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->esAdmin();
    }

    // Si algo no es válido, Laravel responde 422 con los campos con error (RF-18)
    // o vuelve al formulario con el mensaje.
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:60', 'regex:/^[\pL\pN\s.,:;¡!¿?\'&()\/-]+$/u'],
            'recinto' => ['required', 'in:estadio_atahualpa,teatro_bolivar'],
            'imagen_url' => ['nullable', 'url:http,https', 'max:500'],
            // La fecha de inicio y la de fin no pueden quedar en el pasado.
            'inicia_en' => ['required', 'date', 'after_or_equal:now'],
            'termina_en' => ['required', 'date', 'after_or_equal:now', 'after:inicia_en'],
            'publicado' => ['sometimes', 'boolean'],
            // Localidades por escenario: localidades[recinto][i][clave|nombre|precio].
            'localidades' => ['sometimes', 'array'],
            'localidades.*' => ['array'],
            'localidades.*.*.clave' => ['required', 'string', 'max:60'],
            'localidades.*.*.nombre' => ['required', 'string', 'max:40'],
            'localidades.*.*.precio' => ['required', 'numeric', 'min:0', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre del evento',
            'nombre.max' => 'El nombre no puede tener más de 60 caracteres',
            'nombre.regex' => 'El nombre solo puede tener letras, números y signos de puntuación básicos',
            'recinto.required' => 'Elige un escenario',
            'recinto.in' => 'El escenario elegido no existe',
            'imagen_url.url' => 'La imagen debe ser una dirección web que empiece con http:// o https://',
            'inicia_en.required' => 'Indica la fecha y hora de inicio',
            'inicia_en.date' => 'La fecha de inicio no es válida',
            'inicia_en.after_or_equal' => 'La fecha de inicio no puede ser anterior a la fecha actual',
            'termina_en.required' => 'Indica la fecha y hora de fin',
            'termina_en.date' => 'La fecha de fin no es válida',
            'termina_en.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha actual',
            'termina_en.after' => 'La fecha de fin debe ser posterior a la fecha de inicio',
            'localidades.*.*.nombre.required' => 'Cada localidad necesita un nombre',
            'localidades.*.*.nombre.max' => 'El nombre de una localidad no puede tener más de 40 caracteres',
            'localidades.*.*.precio.required' => 'Indica el precio de cada localidad',
            'localidades.*.*.precio.numeric' => 'El precio debe ser un número',
            'localidades.*.*.precio.min' => 'El precio no puede ser negativo',
            'localidades.*.*.precio.max' => 'El precio de una localidad no puede pasar de 10000',
        ];
    }
}
