<?php

namespace App\Console\Commands;

use App\Models\TelegramAdsAd;
use App\Services\TelegramAdStats;
use Illuminate\Console\Command;

final class SyncTelegramStats extends Command
{
    protected $signature = 'ads:sync-stats {--campaign= : Internal campaign ID}';

    protected $description = 'Refresh Telegram campaign performance';

    public function handle(TelegramAdStats $stats): int
    {
        $id = $this->option('campaign');
        if ($id !== null) {
            if (! ctype_digit((string) $id) || (int) $id < 1) {
                return 1;
            }
            $result = $stats->sync((int) $id, true);
            $this->line("Campaign $id: $result");

            return $result === 'ok' ? 0 : 1;
        }
        $failed = 0;
        $ads = TelegramAdsAd::query()->join('ad_campaigns as c', 'c.id', '=', 'telegram_ads_ads.ad_campaign_id')
            ->leftJoin('telegram_ad_syncs as s', 's.campaign_id', '=', 'c.id')
            ->where(fn ($q) => $q->whereNull('s.report_mode')->orWhere('s.report_mode', '!=', 'manual'))
            ->whereNotNull('telegram_ads_ads.telegram_ad_id')->whereIn('c.status', TelegramAdStats::ELIGIBLE)
            ->where(fn ($q) => $q->whereNull('s.phase')->orWhereColumn('s.phase', '!=', 'c.status')->orWhere('s.next_at', '<=', now('UTC')))
            ->orderBy('s.next_at')->pluck('c.id');
        foreach ($ads as $campaign) {
            try {
                $result = $stats->sync((int) $campaign);
            } catch (\Throwable) {
                $result = 'failed: local';
            }
            if (str_starts_with($result, 'failed')) {
                $failed++;
                $this->error("Campaign $campaign: $result");
            }
            if ($result === 'failed: HTTP 429') {
                break;
            }
        }

        return $failed ? 1 : 0;
    }
}
