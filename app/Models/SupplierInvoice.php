<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'invoice_date',
        'due_date',
        'supplier_id',
        'supplier_order_id',
        'total_amount',
        'document_path',
        'payment_proof_path',
        'status',
    ];

    protected $appends = [
        'document_url',
        'payment_proof_url',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'total_amount' => 'decimal:2',
        ];
    }

    protected function documentUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->document_path ? route('supplier-invoices.document', ['supplier_invoice' => $this->id]) : null
        );
    }

    protected function paymentProofUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->payment_proof_path ? route('supplier-invoices.payment-proof', ['supplier_invoice' => $this->id]) : null
        );
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'supplier_id');
    }

    public function supplierOrder(): BelongsTo
    {
        return $this->belongsTo(SupplierOrder::class, 'supplier_order_id');
    }
}