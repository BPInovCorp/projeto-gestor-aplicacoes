<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientLedgerEntryRequest;
use App\Models\ClientLedgerEntry;
use App\Models\Entity;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClientLedgerController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('conta_corrente.ler');

        $clientId = $request->input('client_id');
        $type = $request->input('type');
        $search = $request->input('search');

        $query = ClientLedgerEntry::query()
            ->with(['client:id,name', 'order:id,number'])
            ->when($clientId, fn ($q) => $q->where('client_id', $clientId))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('order', fn ($oq) => $oq->where('number', 'like', "%{$search}%"));
                });
            });

        $totalDebito = (float) (clone $query)->where('type', 'debito')->sum('amount');
        $totalCredito = (float) (clone $query)->where('type', 'credito')->sum('amount');
        $saldo = round($totalDebito - $totalCredito, 2);

        $entries = $query
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $clientOrders = $clientId
            ? Order::where('client_id', $clientId)->orderByDesc('number')->get(['id', 'number', 'client_id'])
            : Order::where('status', 'fechado')->orderByDesc('number')->get(['id', 'number', 'client_id']);

        return Inertia::render('finance/ClientLedger', [
            'entries' => $entries,
            'clients' => Entity::clients()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'clientOrders' => $clientOrders,
            'filters' => $request->only('client_id', 'type', 'search'),
            'summary' => [
                'total_debito' => $totalDebito,
                'total_credito' => $totalCredito,
                'saldo' => $saldo,
            ],
            'canManage' => Gate::allows('conta_corrente.gerir'),
        ]);
    }

    public function store(ClientLedgerEntryRequest $request): RedirectResponse
    {
        Gate::authorize('conta_corrente.gerir');

        ClientLedgerEntry::create($request->validated());

        return back();
    }
}