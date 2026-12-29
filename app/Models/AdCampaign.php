<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\AdCampaignKeyword;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AdCampaign extends Model
{
    protected $fillable = [
        'telegram_user_id',
        'title',
        'target_type',
        'audience',
        'ad_text',
        'destination_url',
        'image_path',
        'budget',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'integer',
            'audience' => 'array',
        ];
    }

    public function telegramUser(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(AdCampaignTarget::class);
    }
    public function keywords(): HasMany
{
    return $this->hasMany(AdCampaignKeyword::class, 'ad_campaign_id');
}

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(
            WalletTransaction::class,
            'ad_campaign_id'
        );
    }
    public function report(): HasOne
{
    return $this->hasOne(AdCampaignReport::class, 'campaign_id');
}
public function telegramAdsAd(): HasOne
{
    return $this->hasOne(TelegramAdsAd::class, 'ad_campaign_id');
}
}

