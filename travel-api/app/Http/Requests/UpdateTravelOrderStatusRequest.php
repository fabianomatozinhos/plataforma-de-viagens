<?php

namespace App\Http\Requests;

use App\Domain\TravelOrders\Enums\TravelOrderStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTravelOrderStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in([
                    TravelOrderStatus::APPROVED->value,
                    TravelOrderStatus::CANCELED->value,
                ]),
            ],
        ];
    }
}
