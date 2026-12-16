<?php

namespace App\Http\Requests;

use App\Models\BankAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('iban')) {
            $this->merge([
                'iban' => BankAccount::normalizeIban((string) $this->input('iban')),
            ]);
        }

        if ($this->has('bic') && $this->input('bic') !== null) {
            $this->merge([
                'bic' => strtoupper(trim((string) $this->input('bic'))),
            ]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'iban' => ['required', 'string', 'regex:/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/'],
            'bic' => ['nullable', 'string', 'max:20'],
            'is_active' => ['required', 'boolean'],
        ];

        if ($this->isMethod('POST')) {
            $rules['balance'] = ['required', 'numeric', 'min:0'];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $iban = (string) $this->input('iban');
                if (empty($iban)) {
                    return;
                }

                $account = $this->route('bank_account');
                $accountId = is_object($account) ? $account->id : $account;
                $hash = hash('sha256', $iban);

                $exists = BankAccount::query()
                    ->where('iban_hash', $hash)
                    ->when($accountId, fn ($q) => $q->where('id', '!=', $accountId))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('iban', 'Este IBAN já se encontra registado.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'O nome da conta é obrigatório.',
            'name.max' => 'O nome da conta não pode exceder 255 caracteres.',
            'iban.required' => 'O IBAN é obrigatório.',
            'iban.regex' => 'O formato do IBAN não é válido (ex.: PT50000000000000000000000).',
            'bic.max' => 'O código BIC/SWIFT não pode exceder 20 caracteres.',
            'balance.required' => 'O saldo inicial é obrigatório.',
            'balance.numeric' => 'O saldo inicial tem de ser um valor numérico.',
            'balance.min' => 'O saldo inicial não pode ser negativo.',
            'is_active.required' => 'O estado é obrigatório.',
            'is_active.boolean' => 'O estado tem de ser verdadeiro ou falso.',
        ];
    }
}