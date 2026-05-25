<?php

namespace App\Http\Requests\Sale;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cliente'                       => ['required', 'string', 'min:2', 'max:255'],
            'produtos'                      => ['required', 'array', 'min:1'],
            'produtos.*.id'                 => ['required', 'integer', 'exists:products,id'],
            'produtos.*.quantidade'         => ['required', 'integer', 'min:1'],
            'produtos.*.preco_unitario'     => ['required', 'numeric', 'min:0.01'],
        ];
    }

    public function messages(): array
    {
        return [
            'cliente.required'                  => 'O nome do cliente é obrigatório.',
            'cliente.min'                       => 'O nome do cliente deve ter pelo menos 2 caracteres.',
            'produtos.required'                 => 'Informe ao menos um produto.',
            'produtos.array'                    => 'Os produtos devem ser uma lista.',
            'produtos.min'                      => 'Informe ao menos um produto.',
            'produtos.*.id.required'            => 'O ID do produto é obrigatório.',
            'produtos.*.id.exists'              => 'O produto informado não existe.',
            'produtos.*.quantidade.required'    => 'A quantidade é obrigatória.',
            'produtos.*.quantidade.min'         => 'A quantidade deve ser pelo menos 1.',
            'produtos.*.preco_unitario.required'=> 'O preço unitário é obrigatório.',
            'produtos.*.preco_unitario.min'     => 'O preço unitário deve ser maior que zero.',
        ];
    }
}
