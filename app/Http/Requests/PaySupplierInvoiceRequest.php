<?php

namespace App\Http\Requests;

use App\Models\SupplierInvoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PaySupplierInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('send_email')) {
            $this->merge([
                'send_email' => filter_var($this->input('send_email'), FILTER_VALIDATE_BOOLEAN),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'send_email' => ['required', 'boolean'],
            'payment_proof' => ['nullable', 'file', 'mimes:pdf,jpeg,png,jpg,webp', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $invoice = $this->route('supplier_invoice');
                if (!$invoice instanceof SupplierInvoice) {
                    return;
                }

                if ($invoice->status !== 'pendente') {
                    $validator->errors()->add('status', 'Apenas faturas pendentes de pagamento podem ser marcadas como pagas.');
                }

                if ($this->boolean('send_email')) {
                    $invoice->loadMissing('supplier');

                    if (empty($invoice->supplier?->email)) {
                        $validator->errors()->add('send_email', 'O fornecedor selecionado não possui endereço de email configurado.');
                    }

                    if (!$this->hasFile('payment_proof') && empty($invoice->payment_proof_path)) {
                        $validator->errors()->add('payment_proof', 'É necessário anexar um comprovativo de pagamento para enviar por email.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'send_email.required' => 'É necessário indicar se pretende enviar o comprovativo por email.',
            'send_email.boolean' => 'A opção de envio por email tem de ser verdadeira ou falsa.',
            'payment_proof.file' => 'O comprovativo de pagamento tem de ser um ficheiro válido.',
            'payment_proof.mimes' => 'O comprovativo deve estar no formato PDF, JPEG, PNG, JPG ou WEBP.',
            'payment_proof.max' => 'O comprovativo não pode ultrapassar 5MB.',
        ];
    }
}