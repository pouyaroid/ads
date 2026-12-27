<?php

namespace App\Services;

use App\Models\AdCampaign;
use App\Models\TelegramAdsAd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

final class TelegramAdStats
{
    public const ELIGIBLE = ['approved', 'active', 'completed'];

    private const FIELDS = ['views', 'clicks', 'actions'];

    private string $stage = 'connection';

    private function fetch(int $ad, int $from, int $to, int $interval, array &$days): void
    {
        $token = (string) config('services.telegram_ads.token');
        $this->stage = 'configuration';
        if ($token === '') {
            throw new \RuntimeException;
        }
        $this->stage = 'connection';
        $res = Http::withToken($token)->acceptJson()->withoutRedirecting()->connectTimeout(6)->timeout(20)
            ->post(rtrim(config('services.telegram_ads.base_url'), '/').'/getAdStats', ['ad_id' => $ad, 'from_time' => $from, 'to_time' => $to, 'interval' => $interval]);
        $this->stage = 'HTTP '.$res->status();
        if (! $res->successful()) {
            throw new \RuntimeException;
        }
        $this->stage = 'API response';
        if ($res->json('ok') !== true) {
            throw new \RuntimeException;
        }
        $rows = $res->json('result');
        $this->stage = 'incomplete intervals';
        if (! is_array($rows) || count($rows) !== intdiv($to - $from, $interval)) {
            throw new \RuntimeException;
        }
        $seen = [];
        foreach ($rows as $item) {
            $start = $item['from_time'] ?? null;
            if (! is_int($start) || $start < $from || $start >= $to || $start % $interval !== 0 || ($item['to_time'] ?? null) !== $start + $interval || isset($seen[$start])) {
                throw new \RuntimeException;
            }
            $seen[$start] = true;
            $day = gmdate('Y-m-d', $start);
            foreach (self::FIELDS as $field) {
                $value = $item[$field] ?? null;
                if (! is_int($value) || $value < 0) {
                    throw new \RuntimeException;
                }
                $days[$day][$field] = ($days[$day][$field] ?? 0) + $value;
            }
        }
    }

    public function sync(int $id, bool $force = false): string
    {
        $lock = Cache::lock('ads-stat-sync-'.$id, 600);
        if (! $lock->get()) {
            return 'busy';
        }
        try {
            $ad = TelegramAdsAd::where('ad_campaign_id', $id)->with('campaign')->first();
            if (! $ad || ! preg_match('/^[1-9][0-9]*$/D', (string) $ad->telegram_ad_id) || ! in_array($ad->campaign->status, self::ELIGIBLE, true)) {
                return 'ineligible';
            }
            $phase = $ad->campaign->status;
            $where = ['campaign_id' => $id];
            $old = DB::table('telegram_ad_syncs')->where($where)->first();
            $now = CarbonImmutable::now('UTC');
            if ($old?->report_mode === 'manual') {
                return 'manual';
            }
            if (! $force && $old && $old->phase === $phase && (! $old->next_at || $old->next_at > $now->toDateTimeString())) {
                return 'skipped';
            }
            $end = intdiv($now->timestamp, 300) * 300;
            $today = $now->startOfDay()->timestamp;
            $start = CarbonImmutable::parse($ad->created_at ?? $ad->campaign->created_at)->utc()->startOfDay()->timestamp;
            $completed = $phase === 'completed' ? ($old?->completed_seen ? CarbonImmutable::parse($old->completed_seen, 'UTC') : $now) : null;
            $next = match ($phase) {
                'approved' => CarbonImmutable::createFromTimestampUTC((intdiv($now->timestamp, 900) + 1) * 900),
                'completed' => $completed->addDay()->isAfter($now) ? $completed->addDay() : null,
                default => CarbonImmutable::createFromTimestampUTC((intdiv($now->timestamp, 300) + 1) * 300)
            };
            if (! $force && $old?->coverage_end && ! $completed) {
                $start = max($start, CarbonImmutable::parse($old->coverage_end, 'UTC')->startOfDay()->subDays(2)->timestamp);
            }
            if ($start >= $end) {
                return 'waiting';
            }
            $days = [];
            try {
                for ($t = $start; $t < $today; $t = $limit) {
                    $limit = min($today, $t + 900 * 86400);
                    $this->fetch((int) $ad->telegram_ad_id, $t, $limit, 86400, $days);
                }
                if ($today < $end) {
                    $this->fetch((int) $ad->telegram_ad_id, $today, $end, 300, $days);
                }
                $this->stage = 'database';
                DB::transaction(function () use ($days, $where, $phase, $completed, $now, $next, $end, $ad) {
                    $fresh = TelegramAdsAd::whereKey($ad->id)->lockForUpdate()->firstOrFail();
                    if ($fresh->telegram_ad_id !== $ad->telegram_ad_id) {
                        throw new \RuntimeException;
                    }
                    foreach (array_chunk($days, 200, true) as $chunk) {
                        $batch = [];
                        foreach ($chunk as $day => $data) {
                            $batch[] = $where + ['day' => $day] + $data;
                        }
                        DB::table('telegram_ad_days')->upsert($batch, ['campaign_id', 'day'], self::FIELDS);
                    }
                    DB::table('telegram_ad_syncs')->updateOrInsert($where, ['synced_at' => $now, 'coverage_end' => gmdate('Y-m-d H:i:s', $end), 'phase' => $phase, 'completed_seen' => $completed, 'next_at' => $next, 'error' => null]);
                });

                return 'ok';
            } catch (Throwable) {
                DB::table('telegram_ad_syncs')->updateOrInsert($where, ['error' => $this->stage, 'phase' => $phase, 'next_at' => CarbonImmutable::createFromTimestampUTC($end + 300)]);

                return 'failed: '.$this->stage;
            }
        } finally {
            $lock->release();
        }
    }

    private function rate(int $numerator, int $denominator): ?float
    {
        return $denominator > 0 ? round(100 * $numerator / $denominator, 2) : null;
    }

    private function label(AdCampaign $campaign): string
    {
        if ($campaign->target_type === 'search') {
            return match ($campaign->targets->first()?->target_type) {
                'channel' => 'عضویت کانال','bot' => 'استارت ربات',default => 'اقدام'
            };
        }
        $url = trim((string) $campaign->destination_url);
        if (preg_match('~^(?:@|https?://(?:www\.)?(?:t\.me|telegram\.me)/)([a-z0-9_]+)/*(?:[?#].*)?$~iD', $url, $m)) {
            if (str_ends_with(strtolower($m[1]), 'bot') || str_contains($url, '?start=')) {
                return 'استارت ربات';
            }
        }

        return 'اقدام';
    }

    public function reports(iterable $campaigns, bool $admin = false): array
    {
        $list = collect($campaigns);
        $ids = $list->pluck('id');
        $states = DB::table('telegram_ad_syncs')->whereIn('campaign_id', $ids)->get()->keyBy('campaign_id');
        $daily = DB::table('telegram_ad_days')->whereIn('campaign_id', $ids)->orderBy('day')->get()->groupBy('campaign_id');
        $out = [];
        foreach ($list as $c) {
            $state = $states->get($c->id);
            $days = $daily->get($c->id, collect());
            $manual = $c->report;
            $mode = $state?->report_mode ?? 'auto';
            $auto = $mode !== 'manual' && $state?->synced_at && $days->isNotEmpty();
            $manualReady = $manual && ($state?->manual_saved_at || ! $manual->telegram_ads_live_url || $manual->views || $manual->clicks || $manual->actions || $manual->cvr > 0);
            $hasManual = $manualReady && ($mode === 'manual' || ($mode === 'hybrid' && (! $auto || $state?->error)));
            $available = in_array($c->status, self::ELIGIBLE, true) && ! empty($c->telegramAdsAd?->telegram_ad_id);
            if (! $admin && ! $available && ! $manual && ! $auto && $mode === 'auto') {
                continue;
            }
            if (! in_array($c->status, ['approved', 'pending', 'active', 'completed'], true)) {
                continue;
            }
            $result = ['source' => $hasManual ? 'manual' : ($auto ? 'api' : 'waiting'), 'label' => match ($state?->destination_kind) {
                'bot' => 'استارت ربات','channel' => 'عضویت کانال',default => $this->label($c)
            }, 'telegram_ads_live_url' => $manual?->telegram_ads_live_url, 'updated' => $hasManual ? ($state?->manual_saved_at ?? $manual->updated_at?->toIso8601String()) : ($auto ? $state?->synced_at : null), 'days' => []];
            if ($admin) {
                $result += ['kind' => $state?->destination_kind, 'mode' => $mode, 'manual_ready' => (bool) $manualReady, 'has_ad' => ! empty($c->telegramAdsAd?->telegram_ad_id), 'can_sync' => $available && $mode !== 'manual', 'error' => $mode === 'manual' ? null : $state?->error, 'synced' => $state?->synced_at];
            }
            if ($hasManual || $auto) {
                foreach (self::FIELDS as $f) {
                    $result[$f] = $hasManual ? (int) $manual->$f : (int) $days->sum($f);
                }
                $result['ctr'] = $this->rate($result['clicks'], $result['views']);
                $result['cvr'] = $hasManual && $manual->clicks ? (float) $manual->cvr : $this->rate($result['actions'], $result['clicks']);
                if (! $hasManual) {
                    $result['days'] = $days->map(fn ($d) => ['day' => $d->day, 'views' => (int) $d->views, 'clicks' => (int) $d->clicks, 'actions' => (int) $d->actions, 'ctr' => $this->rate($d->clicks, $d->views), 'cvr' => $this->rate($d->actions, $d->clicks)])->values()->all();
                }
            }
            $out[$c->id] = $result;
        }

        return $out;
    }
}
