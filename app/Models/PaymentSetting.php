<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = [
        'card_number',
        'card_holder',
        'minimum_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'minimum_amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function current(): ?self
    {
        return self::where('is_active', true)
            ->latest('id')
            ->first();
    }
}
