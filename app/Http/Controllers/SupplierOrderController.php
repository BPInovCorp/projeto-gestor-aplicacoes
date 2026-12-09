<?php

namespace App\Http\Controllers;

use App\Models\SupplierOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SupplierOrderController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('encomendas.ler');

        $search = $request->input('search');

        $supplierOrders = SupplierOrder::query()
            ->with(['supplier:id,name', 'clientOrder:id,number'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                            $supplierQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('clientOrder', function ($orderQuery) use ($search) {
                            $orderQuery->where('number', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('supplier-orders/Index', [
            'supplierOrders' => $supplierOrders,
            'filters' => $request->only('search'),
        ]);
    }

    public function show(SupplierOrder $supplierOrder): Response
    {
        Gate::authorize('encomendas.ler');

        $supplierOrder->load([
            'supplier:id,name',
            'clientOrder:id,number',
            'items.article:id,reference,name',
            'items.vatRate:id,name,value',
        ]);

        return Inertia::render('supplier-orders/Form', [
            'supplierOrder' => $supplierOrder,
        ]);
    }

    public function destroy(SupplierOrder $supplierOrder): RedirectResponse
    {
        Gate::authorize('encomendas.eliminar');

        if ($supplierOrder->status === 'fechado') {
            abort(422, 'Não é possível eliminar uma encomenda de fornecedor no estado fechado.');
        }

        $supplierOrder->delete();

        return back();
    }
}