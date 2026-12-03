<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposalRequest;
use App\Models\Article;
use App\Models\Entity;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\VatRate;
use App\Services\ProposalConversionService;
use App\Services\ProposalPdfService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProposalController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('propostas.ler');

        $search = $request->input('search');

        $proposals = Proposal::query()
            ->with(['client:id,name', 'order:id,proposal_id,number'])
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

        return Inertia::render('proposals/Index', [
            'proposals' => $proposals,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('propostas.criar');

        return Inertia::render('proposals/Form', [
            'clients' => Entity::clients()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'suppliers' => Entity::suppliers()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'articles' => Article::where('is_active', true)->with('vatRate:id,name,value')->orderBy('name')->get(['id', 'reference', 'name', 'price', 'vat_rate_id']),
            'vatRates' => VatRate::where('is_active', true)->orderBy('value')->get(['id', 'name', 'value']),
        ]);
    }

    public function store(ProposalRequest $request): RedirectResponse
    {
        Gate::authorize('propostas.criar');

        DB::transaction(function () use ($request) {
            $proposal = Proposal::create([
                'client_id' => $request->validated('client_id'),
                'valid_until' => $request->validated('valid_until'),
                'notes' => $request->validated('notes'),
                'status' => 'rascunho',
            ]);

            $this->processarLinhas($proposal, $request->validated('items'));
            $proposal->recalculateTotals();
        });

        return redirect()->route('proposals.index');
    }

    public function edit(Proposal $proposal): Response
    {
        Gate::authorize('propostas.atualizar');

        $proposal->load([
            'client:id,name',
            'order:id,proposal_id,number',
            'items.article:id,reference,name',
            'items.supplier:id,name',
            'items.vatRate:id,name,value',
        ]);

        return Inertia::render('proposals/Form', [
            'proposal' => $proposal,
            'clients' => Entity::clients()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'suppliers' => Entity::suppliers()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'articles' => Article::where('is_active', true)->with('vatRate:id,name,value')->orderBy('name')->get(['id', 'reference', 'name', 'price', 'vat_rate_id']),
            'vatRates' => VatRate::where('is_active', true)->orderBy('value')->get(['id', 'name', 'value']),
        ]);
    }

    public function update(ProposalRequest $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('propostas.atualizar');

        if ($proposal->status === 'fechado') {
            abort(422, 'Não é possível alterar uma proposta no estado fechado.');
        }

        DB::transaction(function () use ($request, $proposal) {
            $proposal->update([
                'client_id' => $request->validated('client_id'),
                'valid_until' => $request->validated('valid_until'),
                'notes' => $request->validated('notes'),
            ]);

            $proposal->items()->delete();
            $this->processarLinhas($proposal, $request->validated('items'));
            $proposal->recalculateTotals();
        });

        return redirect()->route('proposals.index');
    }

    public function destroy(Proposal $proposal): RedirectResponse
    {
        Gate::authorize('propostas.eliminar');

        if ($proposal->status === 'fechado') {
            abort(422, 'Não é possível eliminar uma proposta no estado fechado.');
        }

        $proposal->delete();

        return back();
    }

    public function pdf(Proposal $proposal, ProposalPdfService $pdfService): HttpResponse
    {
        Gate::authorize('propostas.ler');

        return $pdfService->download($proposal);
    }

    public function close(Proposal $proposal, ProposalConversionService $conversionService): RedirectResponse
    {
        Gate::authorize('propostas.atualizar');

        try {
            $conversionService->fechar($proposal);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return back();
    }

    public function convert(Proposal $proposal, ProposalConversionService $conversionService): RedirectResponse
    {
        Gate::authorize('propostas.converter');

        try {
            $conversionService->converterParaEncomenda($proposal);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return redirect()->route('proposals.index');
    }

    private function processarLinhas(Proposal $proposal, array $linhas): void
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

            ProposalItem::create([
                'proposal_id' => $proposal->id,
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