<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\DeviceDetectorService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class SupplierOrder extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'number',
        'client_order_id',
        'supplier_id',
        'order_date',
        'status',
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
            'total_net' => 'decimal:2',
            'total_vat' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SupplierOrder $order) {
            if (empty($order->number)) {
                $order->number = ((int) static::query()->max('number')) + 1;
            }
        });
    }

    public function clientOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'client_order_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierOrderItem::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class, 'supplier_order_id');
    }

    public function recalculateTotals(): void
    {
        $items = $this->items()->get();

        $totalNet = 0.0;
        $totalVat = 0.0;
        $totalAmount = 0.0;

        foreach ($items as $item) {
            $subtotal = (float) $item->subtotal;
            $total = (float) $item->total;

            $totalNet += $subtotal;
            $totalVat += round($total - $subtotal, 2);
            $totalAmount += $total;
        }

        $this->update([
            'total_net' => number_format($totalNet, 2, '.', ''),
            'total_vat' => number_format($totalVat, 2, '.', ''),
            'total_amount' => number_format($totalAmount, 2, '.', ''),
        ]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Encomendas - Fornecedores')
            ->logOnly([
                'number',
                'client_order_id',
                'supplier_id',
                'order_date',
                'status',
                'total_amount',
                'notes',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Criar',
                'updated' => 'Atualizar',
                'deleted' => 'Eliminar',
                default => $eventName,
            });
    }

    public function tapActivity(ActivityContract $activity, string $eventName): void
    {
        assert($activity instanceof Activity);

        $activity->properties = $activity->properties->merge([
            'ip' => request()->ip() ?? '127.0.0.1',
            'device' => app(DeviceDetectorService::class)->detectar(request()->userAgent()),
        ]);
    }
}