<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramAdsAd extends Model
{
    protected $fillable = [
        'ad_campaign_id',
        'telegram_ad_id',
        'placement',
        'status',
        'cpm',
        'api_response',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'cpm' => 'decimal:8',
            'api_response' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'ad_campaign_id');
    }
}

