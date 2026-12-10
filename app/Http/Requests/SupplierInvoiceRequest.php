<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $invoice = $this->route('supplier_invoice');
        $invoiceId = is_object($invoice) ? $invoice->id : $invoice;
        $supplierId = $this->input('supplier_id');

        return [
            'supplier_id' => [
                'required',
                Rule::exists('entities', 'id')->where('is_supplier', true),
            ],
            'number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('supplier_invoices', 'number')
                    ->where('supplier_id', $supplierId)
                    ->ignore($invoiceId),
            ],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'supplier_order_id' => [
                'nullable',
                Rule::exists('supplier_orders', 'id')
                    ->where('supplier_id', $supplierId)
                    ->where('status', 'fechado'),
            ],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpeg,png,jpg,webp', 'max:5120'],
            'payment_proof' => ['nullable', 'file', 'mimes:pdf,jpeg,png,jpg,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'A seleção do fornecedor é obrigatória.',
            'supplier_id.exists' => 'A entidade selecionada não é válida ou não está classificada como fornecedor.',
            'number.required' => 'O número da fatura é obrigatório.',
            'number.string' => 'O número da fatura tem de ser texto.',
            'number.max' => 'O número da fatura não pode exceder 100 caracteres.',
            'number.unique' => 'Este número de fatura já se encontra registado para este fornecedor.',
            'invoice_date.required' => 'A data da fatura é obrigatória.',
            'invoice_date.date' => 'A data da fatura não é válida.',
            'due_date.required' => 'A data de vencimento é obrigatória.',
            'due_date.date' => 'A data de vencimento não é válida.',
            'due_date.after_or_equal' => 'A data de vencimento deve ser igual ou posterior à data da fatura.',
            'supplier_order_id.exists' => 'A encomenda selecionada não existe, não pertence a este fornecedor ou não se encontra fechada.',
            'total_amount.required' => 'O valor total é obrigatório.',
            'total_amount.numeric' => 'O valor total tem de ser um valor numérico.',
            'total_amount.min' => 'O valor total não pode ser inferior a zero.',
            'document.file' => 'O documento tem de ser um ficheiro válido.',
            'document.mimes' => 'O documento deve estar no formato PDF, JPEG, PNG, JPG ou WEBP.',
            'document.max' => 'O documento não pode ultrapassar 5MB.',
            'payment_proof.file' => 'O comprovativo de pagamento tem de ser um ficheiro válido.',
            'payment_proof.mimes' => 'O comprovativo de pagamento deve estar no formato PDF, JPEG, PNG, JPG ou WEBP.',
            'payment_proof.max' => 'O comprovativo de pagamento não pode ultrapassar 5MB.',
        ];
    }
}