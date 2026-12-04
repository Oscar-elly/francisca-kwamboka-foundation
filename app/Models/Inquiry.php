<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'subject', 'message', 'status',
        'response_text', 'responded_by', 'responded_at',
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    public function responder()
    {
        return $this->belongsTo(User::class, 'responded_by');
    }
}
