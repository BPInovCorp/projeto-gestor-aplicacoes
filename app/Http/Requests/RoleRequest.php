<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $role = $this->route('role');
        $roleId = is_object($role) ? $role->id : $role;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')->ignore($roleId),
            ],
            'is_active' => ['required', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'O nome do grupo é obrigatório.',
            'name.string' => 'O nome do grupo tem de ser texto.',
            'name.max' => 'O nome do grupo não pode exceder 100 caracteres.',
            'name.unique' => 'Já existe um grupo de permissões com este nome.',
            'is_active.required' => 'O estado é obrigatório.',
            'is_active.boolean' => 'O estado tem de ser verdadeiro ou falso.',
            'permissions.array' => 'As permissões selecionadas têm de ser uma lista válida.',
            'permissions.*.exists' => 'Uma das permissões selecionadas não é válida.',
        ];
    }
}