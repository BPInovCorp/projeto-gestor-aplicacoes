<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalendarEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'entity_id' => ['nullable', 'exists:entities,id'],
            'calendar_event_type_id' => ['required', 'exists:calendar_event_types,id'],
            'calendar_event_action_id' => ['required', 'exists:calendar_event_actions,id'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['pendente', 'concluido', 'cancelado'])],
            'shared_user_ids' => ['nullable', 'array'],
            'shared_user_ids.*' => ['integer', 'exists:users,id'],
            'knowledge_user_ids' => ['nullable', 'array'],
            'knowledge_user_ids.*' => ['integer', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'event_date.required' => 'A data é obrigatória.',
            'event_date.date' => 'A data introduzida não é válida.',
            'start_time.required' => 'A hora de início é obrigatória.',
            'start_time.date_format' => 'A hora deve ter o formato HH:MM.',
            'duration_minutes.required' => 'A duração é obrigatória.',
            'duration_minutes.integer' => 'A duração tem de ser um número inteiro de minutos.',
            'duration_minutes.min' => 'A duração mínima é de 5 minutos.',
            'duration_minutes.max' => 'A duração máxima não pode exceder 24 horas (1440 minutos).',
            'entity_id.exists' => 'A entidade selecionada não é válida.',
            'calendar_event_type_id.required' => 'O tipo de atividade é obrigatório.',
            'calendar_event_type_id.exists' => 'O tipo de atividade selecionado não é válido.',
            'calendar_event_action_id.required' => 'A ação é obrigatória.',
            'calendar_event_action_id.exists' => 'A ação selecionada não é válida.',
            'status.required' => 'O estado é obrigatório.',
            'status.in' => 'O estado selecionado não é válido.',
            'shared_user_ids.array' => 'Os utilizadores de partilha têm de ser uma lista válida.',
            'shared_user_ids.*.exists' => 'Um dos utilizadores selecionados para partilha não existe.',
            'knowledge_user_ids.array' => 'Os utilizadores em conhecimento têm de ser uma lista válida.',
            'knowledge_user_ids.*.exists' => 'Um dos utilizadores selecionados para conhecimento não existe.',
        ];
    }
}