<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ClientLedgerEntryRequest extends FormRequest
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
            'order_id' => ['nullable', 'exists:orders,id'],
            'entry_date' => ['required', 'date'],
            'type' => ['required', Rule::in(['debito', 'credito'])],
            'amount' => ['required', 'numeric', 'gt:0'],
            'description' => ['required', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $orderId = $this->input('order_id');
                $clientId = $this->input('client_id');

                if ($orderId && $clientId) {
                    $orderBelongsToClient = Order::query()
                        ->where('id', $orderId)
                        ->where('client_id', $clientId)
                        ->exists();

                    if (!$orderBelongsToClient) {
                        $validator->errors()->add('order_id', 'A encomenda selecionada não pertence a este cliente.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'A seleção do cliente é obrigatória.',
            'client_id.exists' => 'O cliente selecionado não é válido ou não é cliente.',
            'order_id.exists' => 'A encomenda selecionada não existe.',
            'entry_date.required' => 'A data do movimento é obrigatória.',
            'entry_date.date' => 'A data do movimento tem de ser uma data válida.',
            'type.required' => 'O tipo de movimento é obrigatório.',
            'type.in' => 'O tipo de movimento tem de ser débito ou crédito.',
            'amount.required' => 'O valor do movimento é obrigatório.',
            'amount.numeric' => 'O valor do movimento tem de ser numérico.',
            'amount.gt' => 'O valor do movimento tem de ser superior a zero.',
            'description.required' => 'A descrição do movimento é obrigatória.',
            'description.max' => 'A descrição não pode exceder 255 caracteres.',
        ];
    }
}