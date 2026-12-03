<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Proposal;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ProposalPdfService
{
    public function generate(Proposal $proposal): DomPdfWrapper
    {
        $proposal->load([
            'client.country',
            'items.article',
            'items.vatRate',
        ]);

        $company = CompanySetting::first();
        $logoBase64 = $this->obterLogotipoBase64($company);
        $resumoIva = $this->calcularResumoIva($proposal);

        $pdf = Pdf::loadView('pdf.proposal', [
            'proposal' => $proposal,
            'company' => $company,
            'logoBase64' => $logoBase64,
            'resumoIva' => $resumoIva,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'sans-serif',
        ]);

        return $pdf;
    }

    public function download(Proposal $proposal): Response
    {
        $pdf = $this->generate($proposal);

        return $pdf->download("proposta-{$proposal->number}.pdf");
    }

    private function calcularResumoIva(Proposal $proposal): array
    {
        $resumo = [];

        foreach ($proposal->items as $item) {
            $taxa = (string) number_format((float) $item->vat_percentage, 2, '.', '');
            $subtotal = (float) $item->subtotal;
            $valorIva = round((float) $item->total - $subtotal, 2);

            if (!isset($resumo[$taxa])) {
                $resumo[$taxa] = [
                    'taxa' => $taxa,
                    'base' => 0.0,
                    'valor' => 0.0,
                ];
            }

            $resumo[$taxa]['base'] += $subtotal;
            $resumo[$taxa]['valor'] += $valorIva;
        }

        ksort($resumo);

        return array_values($resumo);
    }

    private function obterLogotipoBase64(?CompanySetting $company): ?string
    {
        if (!$company || empty($company->logo_path)) {
            return null;
        }

        $caminho = null;
        if (Storage::exists($company->logo_path)) {
            $caminho = Storage::path($company->logo_path);
        } elseif (Storage::disk('public')->exists($company->logo_path)) {
            $caminho = Storage::disk('public')->path($company->logo_path);
        }

        if ($caminho && file_exists($caminho)) {
            $conteudo = file_get_contents($caminho);
            if ($conteudo !== false) {
                $extensao = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));
                $mime = match ($extensao) {
                    'png' => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'svg' => 'image/svg+xml',
                    'webp' => 'image/webp',
                    default => 'image/png',
                };

                return 'data:' . $mime . ';base64,' . base64_encode($conteudo);
            }
        }

        return null;
    }
}