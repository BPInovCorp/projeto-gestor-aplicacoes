<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Article;
use App\Models\Entity;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\VatRate;
use App\Services\OrderPdfService;
use App\Services\SupplierOrderConversionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('encomendas.ler');

        $search = $request->input('search');

        $orders = Order::query()
            ->with(['client:id,name', 'proposal:id,number'])
            ->withCount('supplierOrders')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('number', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($clientQuery) use ($search) {
                            $clientQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('orders/Index', [
            'orders' => $orders,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('encomendas.criar');

        return Inertia::render('orders/Form', [
            'clients' => Entity::clients()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'suppliers' => Entity::suppliers()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'articles' => Article::where('is_active', true)->with('vatRate:id,name,value')->orderBy('name')->get(['id', 'reference', 'name', 'price', 'vat_rate_id']),
            'vatRates' => VatRate::where('is_active', true)->orderBy('value')->get(['id', 'name', 'value']),
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        Gate::authorize('encomendas.criar');

        DB::transaction(function () use ($request) {
            $order = Order::create([
                'client_id' => $request->validated('client_id'),
                'valid_until' => $request->validated('valid_until'),
                'notes' => $request->validated('notes'),
                'status' => 'rascunho',
            ]);

            $this->processarLinhas($order, $request->validated('items'));
            $order->recalculateTotals();
        });

        return redirect()->route('orders.index');
    }

    public function edit(Order $order): Response
    {
        Gate::authorize('encomendas.atualizar');

        $order->load([
            'client:id,name',
            'proposal:id,number',
            'supplierOrders:id,client_order_id,number,supplier_id',
            'items.article:id,reference,name',
            'items.supplier:id,name',
            'items.vatRate:id,name,value',
        ]);

        return Inertia::render('orders/Form', [
            'order' => $order,
            'clients' => Entity::clients()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'suppliers' => Entity::suppliers()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'articles' => Article::where('is_active', true)->with('vatRate:id,name,value')->orderBy('name')->get(['id', 'reference', 'name', 'price', 'vat_rate_id']),
            'vatRates' => VatRate::where('is_active', true)->orderBy('value')->get(['id', 'name', 'value']),
        ]);
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('encomendas.atualizar');

        if ($order->status === 'fechado') {
            abort(422, 'Não é possível alterar uma encomenda no estado fechado.');
        }

        DB::transaction(function () use ($request, $order) {
            $order->update([
                'client_id' => $request->validated('client_id'),
                'valid_until' => $request->validated('valid_until'),
                'notes' => $request->validated('notes'),
            ]);

            $order->items()->delete();
            $this->processarLinhas($order, $request->validated('items'));
            $order->recalculateTotals();
        });

        return redirect()->route('orders.index');
    }

    public function destroy(Order $order): RedirectResponse
    {
        Gate::authorize('encomendas.eliminar');

        if ($order->status === 'fechado') {
            abort(422, 'Não é possível eliminar uma encomenda no estado fechado.');
        }

        $order->delete();

        return back();
    }

    public function close(Order $order): RedirectResponse
    {
        Gate::authorize('encomendas.atualizar');

        if ($order->status !== 'rascunho') {
            abort(422, 'Apenas encomendas em estado rascunho podem ser fechadas.');
        }

        $order->update([
            'status' => 'fechado',
            'order_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
        ]);

        return back();
    }

    public function pdf(Order $order, OrderPdfService $pdfService): HttpResponse
    {
        Gate::authorize('encomendas.ler');

        return $pdfService->download($order);
    }

    public function convertToSupplierOrders(Order $order, SupplierOrderConversionService $service): RedirectResponse
    {
        Gate::authorize('encomendas.criar');

        try {
            $service->converter($order);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return redirect()->route('supplier-orders.index');
    }

    private function processarLinhas(Order $order, array $linhas): void
    {
        $vatRates = VatRate::all()->keyBy('id');

        foreach ($linhas as $linha) {
            $vatRate = $vatRates->get($linha['vat_rate_id']);
            $vatPercentage = $vatRate ? (float) $vatRate->value : 0.0;

            $quantity = (float) $linha['quantity'];
            $unitPrice = (float) $linha['unit_price'];
            $costPrice = isset($linha['cost_price']) && $linha['cost_price'] !== '' ? (float) $linha['cost_price'] : null;

            $subtotal = round($quantity * $unitPrice, 2);
            $vatAmount = round($subtotal * ($vatPercentage / 100), 2);
            $total = round($subtotal + $vatAmount, 2);

            OrderItem::create([
                'order_id' => $order->id,
                'article_id' => $linha['article_id'],
                'supplier_id' => $linha['supplier_id'] ?? null,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'cost_price' => $costPrice,
                'vat_rate_id' => $linha['vat_rate_id'],
                'vat_percentage' => $vatPercentage,
                'subtotal' => $subtotal,
                'total' => $total,
            ]);
        }
    }
}