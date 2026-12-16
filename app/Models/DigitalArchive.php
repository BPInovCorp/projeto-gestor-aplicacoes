<?php

namespace App\Models;

use App\Services\DeviceDetectorService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class DigitalArchive extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'title',
        'category',
        'entity_id',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'uploaded_by',
        'notes',
    ];

    protected $hidden = [
        'file_path',
    ];

    protected $appends = [
        'download_url',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    protected function downloadUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => route('digital-archive.download', ['digital_archive' => $this->id])
        );
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Arquivo Digital')
            ->logOnly([
                'title',
                'category',
                'entity_id',
                'original_filename',
                'mime_type',
                'file_size',
                'uploaded_by',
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