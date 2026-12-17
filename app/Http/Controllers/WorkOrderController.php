<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkOrderRequest;
use App\Models\Entity;
use App\Models\Order;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkOrderController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('ordens_trabalho.ler');

        $search = $request->input('search');
        $status = $request->input('status');

        $workOrders = WorkOrder::query()
            ->with(['client:id,name', 'order:id,number', 'assignee:id,name'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('work-orders/Index', [
            'workOrders' => $workOrders,
            'filters' => $request->only('search', 'status'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('ordens_trabalho.criar');

        return Inertia::render('work-orders/Form', [
            'clients' => Entity::clients()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'orders' => Order::orderByDesc('number')->get(['id', 'number', 'client_id']),
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(WorkOrderRequest $request): RedirectResponse
    {
        Gate::authorize('ordens_trabalho.criar');

        $dados = $request->validated();

        if ($dados['status'] === 'concluida' && empty($dados['completed_date'])) {
            $dados['completed_date'] = now()->toDateString();
        } elseif ($dados['status'] === 'cancelada') {
            $dados['completed_date'] = null;
        }

        WorkOrder::create($dados);

        return redirect()->route('work-orders.index');
    }

    public function edit(WorkOrder $workOrder): Response
    {
        Gate::authorize('ordens_trabalho.atualizar');

        $workOrder->load(['client:id,name', 'order:id,number', 'assignee:id,name']);

        $users = User::where('is_active', true)
            ->when($workOrder->assigned_to, fn ($q) => $q->orWhere('id', $workOrder->assigned_to))
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        return Inertia::render('work-orders/Form', [
            'workOrder' => $workOrder,
            'clients' => Entity::clients()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'orders' => Order::orderByDesc('number')->get(['id', 'number', 'client_id']),
            'users' => $users,
        ]);
    }

    public function update(WorkOrderRequest $request, WorkOrder $workOrder): RedirectResponse
    {
        Gate::authorize('ordens_trabalho.atualizar');

        if (in_array($workOrder->status, ['concluida', 'cancelada'], true)) {
            abort(422, 'Não é possível alterar uma ordem de trabalho concluída ou cancelada.');
        }

        $dados = $request->validated();

        if ($dados['status'] === 'concluida' && empty($dados['completed_date'])) {
            $dados['completed_date'] = now()->toDateString();
        } elseif ($dados['status'] === 'cancelada') {
            $dados['completed_date'] = null;
        }

        $workOrder->update($dados);

        return redirect()->route('work-orders.index');
    }

    public function destroy(WorkOrder $workOrder): RedirectResponse
    {
        Gate::authorize('ordens_trabalho.eliminar');

        if (in_array($workOrder->status, ['concluida', 'cancelada'], true)) {
            abort(422, 'Não é possível eliminar uma ordem de trabalho concluída ou cancelada.');
        }

        $workOrder->delete();

        return back();
    }
}