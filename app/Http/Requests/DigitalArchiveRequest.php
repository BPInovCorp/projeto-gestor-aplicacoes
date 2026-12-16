<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DigitalArchiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'entity_id' => ['nullable', 'exists:entities,id'],
            'document' => [
                'required',
                'file',
                'mimes:pdf,jpeg,png,jpg,webp,doc,docx,xls,xlsx,zip,csv,txt',
                'max:10240',
            ],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'O título do documento é obrigatório.',
            'title.max' => 'O título não pode exceder 255 caracteres.',
            'category.required' => 'A categoria é obrigatória.',
            'category.max' => 'A categoria não pode exceder 100 caracteres.',
            'entity_id.exists' => 'A entidade selecionada não é válida.',
            'document.required' => 'O carregamento do ficheiro é obrigatório.',
            'document.file' => 'O documento tem de ser um ficheiro válido.',
            'document.mimes' => 'O formato do ficheiro não é permitido.',
            'document.max' => 'O ficheiro não pode ultrapassar 10MB.',
        ];
    }
}