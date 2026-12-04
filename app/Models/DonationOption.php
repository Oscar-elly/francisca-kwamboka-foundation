<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonationOption extends Model
{
    protected $fillable = [
        'title', 'description', 'suggested_amount', 'currency',
        'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'suggested_amount' => 'decimal:2',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function donations()
    {
        return $this->hasMany(Donation::class);
    }
}
