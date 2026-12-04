<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Donation extends Model
{
    protected $fillable = [
        'donor_name', 'donor_email', 'amount', 'currency',
        'donation_option_id', 'payment_method', 'payment_reference',
        'status', 'notes', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }

    public function option()
    {
        return $this->belongsTo(DonationOption::class, 'donation_option_id');
    }
}
