<?php

namespace App\Models;

use App\Services\DeviceDetectorService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class WorkOrder extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'client_id',
        'order_id',
        'assigned_to',
        'title',
        'description',
        'scheduled_date',
        'completed_date',
        'priority',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'scheduled_date' => 'date:Y-m-d',
            'completed_date' => 'date:Y-m-d',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WorkOrder $workOrder): void {
            $workOrder->number = ((int) static::query()->max('number')) + 1;
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'client_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Ordens de Trabalho')
            ->logOnly([
                'number',
                'client_id',
                'order_id',
                'assigned_to',
                'title',
                'description',
                'scheduled_date',
                'completed_date',
                'priority',
                'status',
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