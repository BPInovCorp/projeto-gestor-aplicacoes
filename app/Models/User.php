<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use App\Services\DeviceDetectorService;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, TwoFactorAuthenticatable, HasRoles, LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'mobile',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function getactivitylogoptions(): logoptions
    {
        return logoptions::defaults()
            ->uselogname('utilizadores')
            ->logonly([
                'name',
                'email',
                'mobile',
                'is_active',
            ])
            ->logonlydirty()
            ->dontsubmitemptylogs()
            ->setdescriptionforevent(fn (string $eventname): string => match ($eventname) {
                'created' => 'criar',
                'updated' => 'atualizar',
                'deleted' => 'eliminar',
                default => $eventname,
            });
    }

    public function tapactivity(activitycontract $activity, string $eventname): void
    {
        assert($activity instanceof activity);

        $activity->properties = $activity->properties->merge([
            'ip' => request()->ip() ?? '127.0.0.1',
            'device' => app(devicedetectorservice::class)->detectar(request()->useragent()),
        ]);
    }
}
