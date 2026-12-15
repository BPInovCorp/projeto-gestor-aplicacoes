<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\DeviceDetectorService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class CalendarEvent extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'entity_id',
        'calendar_event_type_id',
        'calendar_event_action_id',
        'event_date',
        'start_time',
        'duration_minutes',
        'description',
        'status',
    ];

    protected $appends = [
        'start_at',
        'end_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date:Y-m-d',
            'duration_minutes' => 'integer',
        ];
    }

    protected function startTime(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? substr($value, 0, 5) : null
        );
    }

    protected function startAt(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $date = $this->event_date->format('Y-m-d');
                $time = $this->start_time ?? '00:00';

                return "{$date}T{$time}:00";
            }
        );
    }

    protected function endAt(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $date = $this->event_date->format('Y-m-d');
                $time = $this->start_time ?? '00:00';
                $start = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}");

                assert($start instanceof Carbon);

                return $start->addMinutes($this->duration_minutes)->format('Y-m-d\TH:i:s');
            }
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(CalendarEventType::class, 'calendar_event_type_id');
    }

    public function action(): BelongsTo
    {
        return $this->belongsTo(CalendarEventAction::class, 'calendar_event_action_id');
    }

    public function sharedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'calendar_event_user')
            ->wherePivot('type', 'partilha')
            ->withTimestamps();
    }

    public function knowledgeUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'calendar_event_user')
            ->wherePivot('type', 'conhecimento')
            ->withTimestamps();
    }

    public function canBeEditedBy(User $user): bool
    {
        if ($user->hasRole('administrador') || $this->user_id === $user->id) {
            return true;
        }

        if ($this->relationLoaded('sharedUsers')) {
            return $this->sharedUsers->contains('id', $user->id);
        }

        return $this->sharedUsers()->where('users.id', $user->id)->exists();
    }

    public function canBeDeletedBy(User $user): bool
    {
        return $user->hasRole('administrador') || $this->user_id === $user->id;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Calendário')
            ->logOnly([
                'user_id',
                'entity_id',
                'calendar_event_type_id',
                'calendar_event_action_id',
                'event_date',
                'start_time',
                'duration_minutes',
                'description',
                'status',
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