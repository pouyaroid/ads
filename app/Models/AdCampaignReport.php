<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdCampaignReport extends Model
{
    protected $fillable = [
        'campaign_id',
        'views',
        'clicks',
        'actions',
        'cvr',
        'telegram_ads_live_url',
    ];

    protected function casts(): array
    {
        return [
            'views' => 'integer',
            'clicks' => 'integer',
            'actions' => 'integer',
            'cvr' => 'decimal:2',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class);
    }
}

