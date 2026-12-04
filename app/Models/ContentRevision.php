<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property class-string<Page>|class-string<Post> $revisionable_type
 * @property int $revisionable_id
 * @property array{record: array<string, mixed>, sections?: list<array<string, mixed>>} $snapshot
 * @property string $reason
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon $created_at
 */
class ContentRevision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'revisionable_type',
        'revisionable_id',
        'snapshot',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
