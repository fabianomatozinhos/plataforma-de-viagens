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

    /**
     * Retorna mensagens de validacao customizadas.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination.required' => 'O destino e obrigatorio.',
            'destination.string' => 'O destino deve ser um texto valido.',
            'destination.max' => 'O destino deve ter no maximo :max caracteres.',
            'departure_date.required' => 'A data de ida e obrigatoria.',
            'departure_date.date' => 'A data de ida deve ser uma data valida.',
            'departure_date.after_or_equal' => 'A data de ida deve ser hoje ou uma data futura.',
            'return_date.required' => 'A data de volta e obrigatoria.',
            'return_date.date' => 'A data de volta deve ser uma data valida.',
            'return_date.after_or_equal' => 'A data de volta deve ser igual ou posterior a data de ida.',
            'status.prohibited' => 'O status nao pode ser enviado na criacao do pedido.',
            'requester_name.prohibited' => 'O nome do solicitante nao pode ser enviado na criacao do pedido.',
            'user_id.prohibited' => 'O usuario do pedido nao pode ser enviado na criacao do pedido.',
        ];
    }

}
