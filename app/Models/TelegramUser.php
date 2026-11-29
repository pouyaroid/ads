<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramUser extends Model
{
    protected $fillable = [
        'telegram_id',
        'username',
        'first_name',
        'last_name',
        'phone',
        'contact_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'telegram_id' => 'integer',
            'contact_verified_at' => 'datetime',
        ];
    }
public function wallet(): \Illuminate\Database\Eloquent\Relations\HasOne
{
    return $this->hasOne(Wallet::class);
}
}
