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

    public static function minimumAmount(): int
    {
        // Keep the last tariff available to existing wallets if card deposits are paused.
        return (int) (self::current()?->minimum_amount
            ?? self::latest('id')->value('minimum_amount') ?? 500000);
    }

    public static function displayAmount(int $amount): string
    {
        return strtr(number_format($amount), array_combine(
            str_split('0123456789,'), mb_str_split('۰۱۲۳۴۵۶۷۸۹٬')
        ));
    }

    public static function current(): ?self
    {
        return self::where('is_active', true)
            ->latest('id')
            ->first();
    }
}
