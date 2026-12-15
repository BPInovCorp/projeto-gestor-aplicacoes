<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\CompanySettingRequest;
use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanySettingController extends Controller
{
    public function edit(): Response
    {
        Gate::authorize('empresa.gerir');

        $company = CompanySetting::first();

        return Inertia::render('settings/Company', [
            'company' => $company ? [
                'id' => $company->id,
                'name' => $company->name,
                'vat_number' => $company->vat_number,
                'address' => $company->address,
                'postal_code' => $company->postal_code,
                'city' => $company->city,
                'logo_url' => $company->logo_path ? route('company.logo') : null,
            ] : null,
        ]);
    }

    public function update(CompanySettingRequest $request): RedirectResponse
    {
        Gate::authorize('empresa.gerir');

        $company = CompanySetting::first() ?? new CompanySetting();
        $dados = $request->safe()->except(['logo']);

        if ($request->hasFile('logo')) {
            if ($company->logo_path && Storage::exists($company->logo_path)) {
                Storage::delete($company->logo_path);
            }
            $dados['logo_path'] = $request->file('logo')->store('company');
        }

        $company->fill($dados);
        $company->save();

        return back();
    }

    public function logo(): StreamedResponse
    {
        $company = CompanySetting::first();

        if (!$company || empty($company->logo_path) || !Storage::exists($company->logo_path)) {
            abort(404);
        }

        return Storage::response($company->logo_path);
    }
}