<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Models\WorkOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class WorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $workOrder = $this->route('work_order');
        $currentAssignedTo = $workOrder instanceof WorkOrder ? $workOrder->assigned_to : null;
        $requestedAssignedTo = $this->input('assigned_to');

        $assignedToRule = ($workOrder instanceof WorkOrder && (int) $requestedAssignedTo === (int) $currentAssignedTo)
            ? Rule::exists('users', 'id')
            : Rule::exists('users', 'id')->where('is_active', true);

        return [
            'client_id' => [
                'required',
                Rule::exists('entities', 'id')->where('is_client', true),
            ],
            'order_id' => ['nullable', 'exists:orders,id'],
            'assigned_to' => ['nullable', $assignedToRule],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'scheduled_date' => ['nullable', 'date'],
            'completed_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(['baixa', 'normal', 'alta', 'urgente'])],
            'status' => ['required', Rule::in(['pendente', 'em_progresso', 'concluida', 'cancelada'])],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $orderId = $this->input('order_id');
                $clientId = $this->input('client_id');

                if ($orderId && $clientId) {
                    $belongsToClient = Order::query()
                        ->where('id', $orderId)
                        ->where('client_id', $clientId)
                        ->exists();

                    if (!$belongsToClient) {
                        $validator->errors()->add('order_id', 'A encomenda selecionada não pertence ao cliente indicado.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'A seleção do cliente é obrigatória.',
            'client_id.exists' => 'O cliente selecionado não é válido ou não está classificado como cliente.',
            'order_id.exists' => 'A encomenda selecionada não é válida.',
            'assigned_to.exists' => 'O utilizador responsável selecionado não existe ou está inativo.',
            'title.required' => 'O título da ordem de trabalho é obrigatório.',
            'title.max' => 'O título não pode exceder 255 caracteres.',
            'scheduled_date.date' => 'A data prevista não é válida.',
            'completed_date.date' => 'A data de conclusão não é válida.',
            'priority.required' => 'A prioridade é obrigatória.',
            'priority.in' => 'A prioridade selecionada não é válida.',
            'status.required' => 'O estado é obrigatório.',
            'status.in' => 'O estado selecionado não é válido.',
        ];
    }
}