<?php

namespace App\Models;

use App\Services\DeviceDetectorService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class BankAccount extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'iban',
        'iban_hash',
        'bic',
        'balance',
        'is_active',
    ];

    protected $hidden = [
        'iban_hash',
    ];

    protected function casts(): array
    {
        return [
            'iban' => 'encrypted',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public static function normalizeIban(string $iban): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($iban)) ?? '');
    }

    protected static function booted(): void
    {
        static::saving(function (BankAccount $account): void {
            if (!empty($account->iban)) {
                $normalized = static::normalizeIban((string) $account->iban);
                $account->iban = $normalized;
                $account->iban_hash = hash('sha256', $normalized);
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Contas Bancárias')
            ->logOnly([
                'name',
                'bic',
                'balance',
                'is_active',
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