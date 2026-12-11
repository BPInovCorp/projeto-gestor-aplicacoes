<?php

namespace App\Mail;

use App\Models\CompanySetting;
use App\Models\SupplierInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class SupplierPaymentProofMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly SupplierInvoice $invoice
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Comprovativo de Pagamento - Fatura {$this->invoice->number}",
        );
    }

    public function content(): Content
    {
        $company = CompanySetting::first();
        $logoPath = $this->obterCaminhoLogotipo($company);

        return new Content(
            view: 'emails.supplier-payment-proof',
            with: [
                'invoice' => $this->invoice,
                'company' => $company,
                'logoPath' => $logoPath,
            ],
        );
    }

    public function attachments(): array
    {
        if (empty($this->invoice->payment_proof_path) || !Storage::exists($this->invoice->payment_proof_path)) {
            return [];
        }

        $extension = pathinfo($this->invoice->payment_proof_path, PATHINFO_EXTENSION) ?: 'pdf';
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '_', $this->invoice->number) ?? 'fatura';

        return [
            Attachment::fromStorage($this->invoice->payment_proof_path)
                ->as("comprovativo-fatura-{$safeNumber}.{$extension}"),
        ];
    }

    private function obterCaminhoLogotipo(?CompanySetting $company): ?string
    {
        if (!$company || empty($company->logo_path)) {
            return null;
        }

        if (Storage::exists($company->logo_path)) {
            return Storage::path($company->logo_path);
        }

        if (Storage::disk('public')->exists($company->logo_path)) {
            return Storage::disk('public')->path($company->logo_path);
        }

        return null;
    }
}