<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property 'news'|'blog'|'article' $type
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string $body
 * @property string|null $image_path
 * @property 'draft'|'published' $status
 * @property \Illuminate\Support\Carbon|null $published_at
 */
class Post extends Model
{
    protected $fillable = [
        'type', 'title', 'slug', 'excerpt', 'body', 'image_path',
        'status', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(ContentRevision::class, 'revisionable')->latest('id');
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return str_starts_with($this->image_path, 'assets/')
            ? '/'.$this->image_path
            : '/storage/'.$this->image_path;
    }
}
