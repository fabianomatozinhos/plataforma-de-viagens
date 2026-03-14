<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTravelOrderRequest extends FormRequest
{
    /**
     * Determina se o usuario esta autorizado a realizar esta requisicao.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retorna as regras de validacao aplicaveis a requisicao.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'destination' => ['required', 'string', 'max:255'],
            'departure_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['required', 'date', 'after_or_equal:departure_date'],
            'status' => ['prohibited'],
            'requester_name' => ['prohibited'],
            'user_id' => ['prohibited'],
        ];
    }

}
