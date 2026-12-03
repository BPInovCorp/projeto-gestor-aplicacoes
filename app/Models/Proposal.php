<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Proposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'client_id',
        'proposal_date',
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
            'proposal_date' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
            'total_cost' => 'decimal:2',
            'total_net' => 'decimal:2',
            'total_vat' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Proposal $proposal) {
            if (empty($proposal->number)) {
                $proposal->number = ((int) static::query()->max('number')) + 1;
            }
            if (empty($proposal->valid_until) && empty($proposal->proposal_date)) {
                $proposal->valid_until = now()->addDays(30)->toDateString();
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'client_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProposalItem::class);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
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