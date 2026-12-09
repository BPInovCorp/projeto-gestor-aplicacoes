<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'proposal_id',
        'client_id',
        'order_date',
        'valid_until',
        'status',
        'total_cost',
        'total_net',
        'total_vat',
        'total_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'order_date' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
            'total_cost' => 'decimal:2',
            'total_net' => 'decimal:2',
            'total_vat' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->number)) {
                $order->number = ((int) static::query()->max('number')) + 1;
            }
        });
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'client_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function supplierOrders(): HasMany
    {
        return $this->hasMany(SupplierOrder::class, 'client_order_id');
    }

    public function recalculateTotals(): void
    {
        $items = $this->items()->get();

        $totalCost = 0.0;
        $totalNet = 0.0;
        $totalVat = 0.0;
        $totalAmount = 0.0;

        foreach ($items as $item) {
            $cost = (float) ($item->cost_price ?? 0);
            $qty = (float) $item->quantity;
            $subtotal = (float) $item->subtotal;
            $total = (float) $item->total;

            $totalCost += round($cost * $qty, 2);
            $totalNet += $subtotal;
            $totalVat += round($total - $subtotal, 2);
            $totalAmount += $total;
        }

        $this->update([
            'total_cost' => number_format($totalCost, 2, '.', ''),
            'total_net' => number_format($totalNet, 2, '.', ''),
            'total_vat' => number_format($totalVat, 2, '.', ''),
            'total_amount' => number_format($totalAmount, 2, '.', ''),
        ]);
    }
}