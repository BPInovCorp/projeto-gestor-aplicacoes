<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => [
                'required',
                Rule::exists('entities', 'id')->where('is_client', true),
            ],
            'valid_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.article_id' => ['required', 'exists:articles,id'],
            'items.*.supplier_id' => [
                'nullable',
                Rule::exists('entities', 'id')->where('is_supplier', true),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.vat_rate_id' => ['required', 'exists:vat_rates,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'A seleção do cliente é obrigatória.',
            'client_id.exists' => 'O cliente selecionado não é válido ou não está classificado como cliente.',
            'valid_until.date' => 'A data de validade introduzida não é válida.',
            'items.required' => 'A proposta tem de conter pelo menos uma linha de artigo.',
            'items.array' => 'As linhas de artigo têm de ser uma lista válida.',
            'items.min' => 'A proposta tem de conter pelo menos uma linha de artigo.',
            'items.*.article_id.required' => 'O artigo é obrigatório em todas as linhas.',
            'items.*.article_id.exists' => 'O artigo selecionado não é válido.',
            'items.*.supplier_id.exists' => 'A entidade fornecedora selecionada não é válida ou não está classificada como fornecedor.',
            'items.*.quantity.required' => 'A quantidade é obrigatória.',
            'items.*.quantity.numeric' => 'A quantidade tem de ser um número.',
            'items.*.quantity.gt' => 'A quantidade tem de ser superior a zero.',
            'items.*.unit_price.required' => 'O preço unitário é obrigatório.',
            'items.*.unit_price.numeric' => 'O preço unitário tem de ser um valor numérico.',
            'items.*.unit_price.min' => 'O preço unitário não pode ser inferior a zero.',
            'items.*.cost_price.numeric' => 'O preço de custo tem de ser um valor numérico.',
            'items.*.cost_price.min' => 'O preço de custo não pode ser inferior a zero.',
            'items.*.vat_rate_id.required' => 'A taxa de IVA é obrigatória.',
            'items.*.vat_rate_id.exists' => 'A taxa de IVA selecionada não é válida.',
        ];
    }
}