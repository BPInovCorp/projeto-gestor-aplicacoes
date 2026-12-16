<?php

namespace App\Http\Controllers;

use App\Http\Requests\BankAccountRequest;
use App\Models\BankAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BankAccountController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('contas_bancarias.ler');

        $search = $request->input('search');

        $accounts = BankAccount::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('bic', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (BankAccount $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'iban' => $account->iban,
                'bic' => $account->bic,
                'balance' => $account->balance,
                'is_active' => (bool) $account->is_active,
            ]);

        return Inertia::render('finance/BankAccounts', [
            'accounts' => $accounts,
            'filters' => $request->only('search'),
            'canManage' => Gate::allows('contas_bancarias.gerir'),
        ]);
    }

    public function store(BankAccountRequest $request): RedirectResponse
    {
        Gate::authorize('contas_bancarias.gerir');

        BankAccount::create($request->validated());

        return back();
    }

    public function update(BankAccountRequest $request, BankAccount $bankAccount): RedirectResponse
    {
        Gate::authorize('contas_bancarias.gerir');

        $bankAccount->update($request->safe()->except(['balance']));

        return back();
    }

    public function destroy(BankAccount $bankAccount): RedirectResponse
    {
        Gate::authorize('contas_bancarias.gerir');

        $bankAccount->delete();

        return back();
    }
}