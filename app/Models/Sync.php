<?php

declare(strict_types=1);

namespace App\Models;

use Eloquent\Pathogen\AbsolutePath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Sync extends Model
{
    use HasFactory;

    public const STUCK_AFTER_MINUTES = 10;

    protected $table = 'sync';

    protected $fillable = [
        'user_id',
        'filename',
        'completed',
        'sync_id',
    ];

    protected $casts = [
        'completed' => 'bool',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeWhereIsCompleted(Builder $query)
    {
        return $query->where('completed', true)->whereNotNull('sync_id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(RemarkableDocumentShare::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }

    public function hasError(): bool
    {
        $definiteError = $this->logs()->where('severity', 'error')->count() > 0;
        $isOld = $this->created_at->addMinutes(self::STUCK_AFTER_MINUTES)->lessThan(now());

        return (! $this->completed && $isOld) || $definiteError;
    }

    public function complete(): void
    {
        $this->completed = true;
        $this->save();
    }

    public static function formatForResponse(self $sync): array
    {
        return [
            'id' => $sync->id,
            'filename' => AbsolutePath::fromString($sync->filename)->name(),
            'path' => $sync->filename,
            'created_at' => $sync->created_at->diffForHumans(),
            'completed' => $sync->completed,
            'error' => $sync->hasError(),
        ];
    }

    /**
     * Get the latest sync metadata for a collection of file paths, keyed by path.
     *
     * @param  Collection<string>  $filePaths
     * @return Collection<string, array>
     */
    public static function syncMetadataForFiles(Collection $filePaths): Collection
    {
        if ($filePaths->isEmpty()) {
            return collect();
        }

        return static::fromSub(
            fn ($query) => $query->select('*')
                ->selectRaw('ROW_NUMBER() OVER (PARTITION BY filename ORDER BY created_at DESC) as rowNumber')
                ->from('sync')
                ->whereIn('filename', $filePaths),
            'ranked_sync')
            ->where('rowNumber', 1)
            ->get()
            ->map(static::formatForResponse(...))
            ->keyBy('path');
    }
}
