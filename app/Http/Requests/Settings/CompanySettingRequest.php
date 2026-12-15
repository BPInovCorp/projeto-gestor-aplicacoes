<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class CompanySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'vat_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'O nome da empresa é obrigatório.',
            'name.string' => 'O nome da empresa tem de ser texto.',
            'name.max' => 'O nome da empresa não pode exceder 255 caracteres.',
            'vat_number.max' => 'O número de contribuinte não pode exceder 50 caracteres.',
            'address.max' => 'A morada não pode exceder 255 caracteres.',
            'postal_code.max' => 'O código postal não pode exceder 20 caracteres.',
            'city.max' => 'A localidade não pode exceder 255 caracteres.',
            'logo.image' => 'O logótipo tem de ser uma imagem válida.',
            'logo.mimes' => 'O logótipo deve estar no formato JPEG, PNG, JPG ou WEBP.',
            'logo.max' => 'O logótipo não pode ultrapassar 2MB.',
        ];
    }
}