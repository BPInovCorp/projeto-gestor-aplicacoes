<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaySupplierInvoiceRequest;
use App\Http\Requests\SupplierInvoiceRequest;
use App\Mail\SupplierPaymentProofMail;
use App\Models\Entity;
use App\Models\SupplierInvoice;
use App\Models\SupplierOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierInvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('faturas_fornecedores.ler');

        $search = $request->input('search');

        $invoices = SupplierInvoice::query()
            ->with(['supplier:id,name,email', 'supplierOrder:id,number'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                            $supplierQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('supplierOrder', function ($orderQuery) use ($search) {
                            $orderQuery->where('number', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('supplier-invoices/Index', [
            'invoices' => $invoices,
            'filters' => $request->only('search'),
            'canPay' => Gate::allows('faturas_fornecedores.pagar'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('faturas_fornecedores.criar');

        return Inertia::render('supplier-invoices/Form', [
            'suppliers' => Entity::suppliers()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'supplierOrders' => SupplierOrder::where('status', 'fechado')->orderByDesc('number')->get(['id', 'number', 'supplier_id', 'total_amount']),
        ]);
    }

    public function store(SupplierInvoiceRequest $request): RedirectResponse
    {
        Gate::authorize('faturas_fornecedores.criar');

        $dados = $request->safe()->except(['document', 'payment_proof']);
        $dados['status'] = 'pendente';

        if ($request->hasFile('document')) {
            $dados['document_path'] = $request->file('document')->store('supplier-invoices');
        }

        if ($request->hasFile('payment_proof')) {
            $dados['payment_proof_path'] = $request->file('payment_proof')->store('supplier-invoices');
        }

        SupplierInvoice::create($dados);

        return redirect()->route('supplier-invoices.index');
    }

    public function edit(SupplierInvoice $supplierInvoice): Response
    {
        Gate::authorize('faturas_fornecedores.atualizar');

        $supplierInvoice->load(['supplier:id,name,email', 'supplierOrder:id,number']);

        return Inertia::render('supplier-invoices/Form', [
            'invoice' => $supplierInvoice,
            'suppliers' => Entity::suppliers()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'supplierOrders' => SupplierOrder::where('status', 'fechado')->orderByDesc('number')->get(['id', 'number', 'supplier_id', 'total_amount']),
            'canPay' => Gate::allows('faturas_fornecedores.pagar'),
        ]);
    }

    public function update(SupplierInvoiceRequest $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        Gate::authorize('faturas_fornecedores.atualizar');

        if ($supplierInvoice->status === 'paga') {
            abort(422, 'Não é possível alterar uma fatura que já se encontra paga.');
        }

        $dados = $request->safe()->except(['document', 'payment_proof']);

        if ($request->hasFile('document')) {
            if ($supplierInvoice->document_path && Storage::exists($supplierInvoice->document_path)) {
                Storage::delete($supplierInvoice->document_path);
            }
            $dados['document_path'] = $request->file('document')->store('supplier-invoices');
        }

        if ($request->hasFile('payment_proof')) {
            if ($supplierInvoice->payment_proof_path && Storage::exists($supplierInvoice->payment_proof_path)) {
                Storage::delete($supplierInvoice->payment_proof_path);
            }
            $dados['payment_proof_path'] = $request->file('payment_proof')->store('supplier-invoices');
        }

        $supplierInvoice->update($dados);

        return redirect()->route('supplier-invoices.index');
    }

    public function destroy(SupplierInvoice $supplierInvoice): RedirectResponse
    {
        Gate::authorize('faturas_fornecedores.atualizar');

        if ($supplierInvoice->status === 'paga') {
            abort(422, 'Não é possível eliminar uma fatura que já se encontra paga.');
        }

        if ($supplierInvoice->document_path && Storage::exists($supplierInvoice->document_path)) {
            Storage::delete($supplierInvoice->document_path);
        }

        if ($supplierInvoice->payment_proof_path && Storage::exists($supplierInvoice->payment_proof_path)) {
            Storage::delete($supplierInvoice->payment_proof_path);
        }

        $supplierInvoice->delete();

        return back();
    }

    public function pay(PaySupplierInvoiceRequest $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        Gate::authorize('faturas_fornecedores.pagar');

        DB::transaction(function () use ($request, $supplierInvoice): void {
            $dados = [
                'status' => 'paga',
            ];

            if ($request->hasFile('payment_proof')) {
                if ($supplierInvoice->payment_proof_path && Storage::exists($supplierInvoice->payment_proof_path)) {
                    Storage::delete($supplierInvoice->payment_proof_path);
                }
                $dados['payment_proof_path'] = $request->file('payment_proof')->store('supplier-invoices');
            }

            $supplierInvoice->update($dados);
        });

        $supplierInvoice->refresh();
        $supplierInvoice->load('supplier');

        if ($request->boolean('send_email') && !empty($supplierInvoice->supplier?->email)) {
            Mail::to($supplierInvoice->supplier->email)
                ->send(new SupplierPaymentProofMail($supplierInvoice));
        }

        return redirect()->route('supplier-invoices.index');
    }

    public function document(SupplierInvoice $supplierInvoice): StreamedResponse
    {
        Gate::authorize('faturas_fornecedores.ler');

        if (!$supplierInvoice->document_path || !Storage::exists($supplierInvoice->document_path)) {
            abort(404);
        }

        return Storage::response($supplierInvoice->document_path);
    }

    public function paymentProof(SupplierInvoice $supplierInvoice): StreamedResponse
    {
        Gate::authorize('faturas_fornecedores.ler');

        if (!$supplierInvoice->payment_proof_path || !Storage::exists($supplierInvoice->payment_proof_path)) {
            abort(404);
        }

        return Storage::response($supplierInvoice->payment_proof_path);
    }
}