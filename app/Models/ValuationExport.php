<?php

namespace App\Models;

use App\ValuationExportStatus;
use Database\Factories\ValuationExportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'uuid',
    'user_id',
    'status',
    'filters',
    'disk',
    'file_path',
    'file_name',
    'file_size',
    'attempts',
    'error_message',
    'started_at',
    'completed_at',
    'failed_at',
])]
class ValuationExport extends Model
{
    /** @use HasFactory<ValuationExportFactory> */
    use HasFactory;

    /**
     * Boot model event hooks to guarantee an unguessable UUID and default pending status.
     */
    protected static function booted(): void
    {
        static::creating(function (self $export): void {
            if (blank($export->uuid)) {
                $export->uuid = (string) Str::uuid();
            }

            if ($export->status === null) {
                $export->status = ValuationExportStatus::Pending;
            }
        });
    }

    /**
     * Use UUID for route model binding to avoid sequential ID enumeration.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array{
     *     status: class-string<ValuationExportStatus>,
     *     filters: 'array',
     *     file_size: 'integer',
     *     attempts: 'integer',
     *     started_at: 'datetime',
     *     completed_at: 'datetime',
     *     failed_at: 'datetime',
     * }
     */
    protected function casts(): array
    {
        return [
            'status' => ValuationExportStatus::class,
            'filters' => 'array',
            'file_size' => 'integer',
            'attempts' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    /**
     * Scope export records owned by the specified user.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where($this->qualifyColumn('user_id'), $userId);
    }

    /**
     * Determine whether the export has completed and is ready to download.
     */
    public function isCompleted(): bool
    {
        return $this->status === ValuationExportStatus::Completed;
    }

    /**
     * Determine whether the export has failed.
     */
    public function isFailed(): bool
    {
        return $this->status === ValuationExportStatus::Failed;
    }

    /**
     * Get the administrator who requested this valuation PDF export.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
