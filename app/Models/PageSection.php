<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $page_id
 * @property string $section_type
 * @property string|null $eyebrow
 * @property string $title
 * @property string|null $body
 * @property string|null $image_path
 * @property int $sort_order
 * @property bool $is_enabled
 */
class PageSection extends Model
{
    protected $fillable = [
        'page_id',
        'section_type',
        'eyebrow',
        'title',
        'body',
        'image_path',
        'link_label',
        'link_url',
        'sort_order',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}