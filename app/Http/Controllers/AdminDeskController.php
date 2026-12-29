<?php

namespace App\Http\Controllers;

use App\Models\AdCampaign;
use App\Models\TelegramUser;
use App\Models\WalletTransaction;
use App\Services\TelegramAdStats;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class AdminDeskController extends Controller
{
    private const ZONE = 'Asia/Tehran';

    private string $admin;

    private function authorizeTelegram(Request $r): void
    {
        $token = (string) config('services.telegram.bot_token');
        $this->admin = (string) config('services.telegram.admin_id');
        $raw = $r->header('X-Telegram-Init-Data', '');
        abort_unless($token !== '' && preg_match('/^[1-9][0-9]+$/D', $this->admin) && is_string($raw) && strlen($raw) <= 8192, 403);
        parse_str($raw, $data);
        $hash = $data['hash'] ?? null;
        unset($data['hash']);
        abort_unless(is_string($hash) && count(array_filter($data, 'is_string')) === count($data), 403);
        ksort($data);
        $lines = [];
        foreach ($data as $k => $v) {
            $lines[] = $k.'='.$v;
        }
        $key = hash_hmac('sha256', $token, 'WebAppData', true);
        abort_unless(hash_equals(hash_hmac('sha256', implode("\n", $lines), $key), $hash), 403);
        $date = (int) ($data['auth_date'] ?? 0);
        $user = json_decode($data['user'] ?? '', true);
        abort_unless($date >= time() - 3600 && $date <= time() + 30 && is_array($user) && ($user['id'] ?? null) === (int) $this->admin, 403);
    }

    public function __invoke(Request $r, string $action): JsonResponse
    {
        $this->authorizeTelegram($r);
        $r->validate(['page' => 'sometimes|integer|min:1|max:100000', 'q' => 'nullable|string|max:100', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'min' => 'nullable|integer|min:0', 'max' => 'nullable|integer|min:0', 'status' => 'nullable|string|max:30', 'type' => 'nullable|string|max:30', 'media' => 'nullable|in:text,image', 'owner' => 'nullable|integer|min:1']);
        abort_if($r->from && $r->to && $r->from > $r->to, 422);
        $res = match ($action) {
            'dashboard' => $this->dashboard($r),
            'campaigns' => $this->campaigns($r),
            'reportMode' => $this->reportMode($r),
            'statDestination' => $this->statDestination($r),
            'syncStats' => $this->refreshStats($r),
            'detail' => $this->detail($r),
            'people' => $this->people($r),
            'money' => $this->money($r),
            'reports' => $this->reports()->select('id', 'name', 'created_at')->latest('id')->paginate(20),
            'open' => $this->openReport($r),
            'deposits' => $this->payments($r),
            'saveDeposits' => $this->savePayments($r),
            'save' => $this->save($r),
            'delete' => $this->deleteReport($r),
            default => abort(404)
        };

        return response()->json($res)->header('Cache-Control', 'private, no-store');
    }

    private function range(Builder $q, Request $r, string $column): Builder
    {
        foreach (['from', 'to'] as $name) {
            if ($r->filled($name)) {
                $day = CarbonImmutable::parse($r->input($name), self::ZONE)->startOfDay();
                $q->where($column, $name === 'from' ? '>=' : '<', ($name === 'from' ? $day : $day->addDay())->utc()->toDateTimeString());
            }
        }

        return $q;
    }

    private function userSearch(Builder $q, string $term): void
    {
        $q->where(function ($b) use ($term) {
            foreach (['username', 'first_name', 'last_name', 'phone', 'telegram_id'] as $col) {
                $b->orWhere($col, 'like', '%'.ltrim($term, '@').'%');
            }
            if (ctype_digit($term)) {
                $b->orWhere('id', $term);
            }
        });
    }

    private function base(): Builder
    {
        $ledger = DB::table('wallet_transactions')->whereNotNull('ad_campaign_id')->whereIn('type', ['campaign', 'refund'])
            ->selectRaw("ad_campaign_id, telegram_user_id, MIN(CASE WHEN type='campaign' THEN created_at END) AS charged_at, SUM(CASE WHEN type='campaign' THEN CAST(amount AS SIGNED) ELSE -CAST(amount AS SIGNED) END) AS net")
            ->groupBy('ad_campaign_id', 'telegram_user_id');

        return AdCampaign::query()->leftJoinSub($ledger, 'ledger', function ($join) {
            $join->on('ledger.ad_campaign_id', '=', 'ad_campaigns.id')->on('ledger.telegram_user_id', '=', 'ad_campaigns.telegram_user_id');
        })->select('ad_campaigns.*', 'ledger.net', 'ledger.charged_at')->with('telegramUser');
    }

    private function sales(): Builder
    {
        return $this->base()->whereIn('status', ['active', 'completed'])->where('ledger.net', '>', 0)
            ->whereHas('telegramUser', fn ($u) => $u->where('telegram_id', '!=', $this->admin));
    }

    private function row(AdCampaign $c): array
    {
        $u = $c->telegramUser;
        $eligible = in_array($c->status, ['active', 'completed'], true) && (string) $u->telegram_id !== $this->admin;

        return ['id' => $c->id, 'title' => $c->title, 'type' => $c->target_type, 'status' => $c->status, 'budget' => $c->budget, 'sale' => $eligible ? max(0, (int) $c->net) : 0, 'charged' => $c->charged_at, 'created' => $c->created_at, 'updated' => $c->updated_at, 'user' => $u->only(['id', 'telegram_id', 'first_name', 'last_name', 'username']), 'image' => (bool) $c->image_path];
    }

    private function dashboard(Request $r): array
    {
        $sales = $this->range($this->sales(), $r, 'ledger.charged_at');
        $stats = AdCampaign::query()->selectRaw('status,count(*) as n')->groupBy('status')->pluck('n', 'status');
        $drafts = AdCampaign::with('telegramUser')->where('status', 'draft')->orderByDesc('updated_at')->orderByDesc('id')->limit(6)->get()->map(fn ($c) => $this->row($c));
        $series = [];
        $start = CarbonImmutable::now(self::ZONE)->startOfDay()->subDays(6);
        for ($i = 0; $i < 7; $i++) {
            $series[$start->addDays($i)->toDateString()] = 0;
        }
        foreach ($this->sales()->where('ledger.charged_at', '>=', $start->utc())->select('ledger.charged_at', 'ledger.net')->toBase()->cursor() as $row) {
            $day = CarbonImmutable::parse($row->charged_at, 'UTC')->setTimezone(self::ZONE)->toDateString();
            if (isset($series[$day])) {
                $series[$day] += (int) $row->net;
            }
        }

        $trends = ['sales' => $series];
        foreach (['people' => TelegramUser::query(), 'campaigns' => AdCampaign::query()] as $key => $query) {
            $counts = array_fill_keys(array_keys($series), 0);
            foreach ($query->where('created_at', '>=', $start->utc())->select('created_at')->toBase()->cursor() as $row) {
                $day = CarbonImmutable::parse($row->created_at, 'UTC')->setTimezone(self::ZONE)->toDateString();
                if (isset($counts[$day])) {
                    $counts[$day]++;
                }
            }
            $trends[$key] = $counts;
        }

        return ['sales' => (int) (clone $sales)->sum('ledger.net'), 'sold' => $sales->count(), 'stats' => $stats, 'drafts' => $drafts, 'trends' => $trends,
            'deposits' => (int) $this->range($this->credited(), $r, 'created_at')->sum('amount'),
            'users' => TelegramUser::count(), 'newUsers' => $this->range(TelegramUser::query(), $r, 'created_at')->count(), 'balances' => (int) DB::table('wallets')->sum('balance')];
    }

    private function campaigns(Request $r): array
    {
        $selling = $r->boolean('selling');
        $q = $this->range($selling ? $this->sales() : $this->base(), $r, $selling ? 'ledger.charged_at' : 'ad_campaigns.updated_at');
        foreach (['status' => 'status', 'type' => 'target_type', 'owner' => 'ad_campaigns.telegram_user_id'] as $k => $col) {
            if ($r->filled($k)) {
                $q->where($col, $r->input($k));
            }
        }
        if ($r->filled('media')) {
            $q->whereNull('image_path', 'and', $r->media === 'image');
        }
        $this->amounts($q, $r, $selling ? 'ledger.net' : 'budget');
        if ($r->filled('q')) {
            $q->where(function ($b) use ($r) {
                $b->where('title', 'like', '%'.$r->q.'%')->orWhereHas('telegramUser', fn ($u) => $this->userSearch($u, $r->q));
                if (ctype_digit($r->q)) {
                    $b->orWhere('ad_campaigns.id', $r->q);
                }
            });
        }
        $q->orderByDesc($selling ? 'ledger.charged_at' : 'ad_campaigns.updated_at')->orderByDesc('ad_campaigns.id');
        if ($selling && $r->boolean('all')) {
            $rows = $q->limit(501)->get();
            abort_if($rows->count() > 500, 422, 'حداکثر ۵۰۰ کمپین؛ فیلترها را محدودتر کنید.');

            return ['data' => $rows->map(fn ($c) => $this->row($c))];
        }

        return $q->paginate(20)->through(fn ($c) => $this->row($c))->toArray();
    }

    private function amounts(Builder $q, Request $r, string $col): void
    {
        foreach (['min' => '>=', 'max' => '<='] as $k => $op) {
            if ($r->filled($k)) {
                $q->where($col, $op, (int) $r->input($k));
            }
        }
    }

    private function reportMode(Request $r): array
    {
        $v = $r->validate(['id' => 'required|integer|min:1', 'mode' => 'required|in:auto,manual,hybrid']);
        $c = AdCampaign::whereIn('status', ['pending', 'approved', 'active', 'completed'])->findOrFail($v['id']);
        $lock = Cache::lock('ads-stat-sync-'.$c->id, 600);
        abort_unless($lock->get(), 409, 'همگام‌سازی در حال اجراست. کمی بعد دوباره تلاش کنید.');
        try {
            $key = ['campaign_id' => $c->id];
            $previous = DB::table('telegram_ad_syncs')->where($key)->value('report_mode') ?? 'auto';
            if ($previous !== $v['mode']) {
                DB::table('telegram_ad_syncs')->updateOrInsert($key, ['report_mode' => $v['mode'], 'phase' => null, 'next_at' => null]);
            }
        } finally {
            $lock->release();
        }

        return $this->detail($r);
    }

    private function statDestination(Request $r): array
    {
        $v = $r->validate(['id' => 'required|integer|min:1', 'kind' => 'required|in:bot,channel,auto']);
        $c = AdCampaign::whereKey($v['id'])->whereHas('telegramAdsAd')->firstOrFail();
        DB::table('telegram_ad_syncs')->updateOrInsert(['campaign_id' => $c->id], ['destination_kind' => $v['kind'] === 'auto' ? null : $v['kind']]);

        return $this->detail($r);
    }

    private function refreshStats(Request $r): array
    {
        $id = (int) $r->validate(['id' => 'required|integer|min:1'])['id'];
        $result = app(TelegramAdStats::class)->sync($id, true);

        return ['result' => $result, 'campaign' => $this->detail($r)];
    }

    private function detail(Request $r): array
    {
        $id = $r->validate(['id' => 'required|integer|min:1'])['id'];
        $c = $this->base()->with(['targets', 'keywords', 'report', 'telegramUser.wallet'])->whereKey($id)->firstOrFail();
        $u = $c->telegramUser;

        return $this->row($c) + ['audience' => \App\Services\UserAudience::summary($c->audience), 'text' => $c->ad_text, 'destination' => $c->destination_url, 'targets' => $c->targets->map->only(['target_username', 'target_type']), 'keywords' => $c->keywords->pluck('keyword'), 'report' => app(TelegramAdStats::class)->reports([$c], true)[$c->id] ?? null,
            'photo' => $c->image_path ? Storage::disk('public')->url($c->image_path) : null,
            'phone' => $u->phone, 'joined' => $u->created_at, 'verified' => $u->contact_verified_at, 'balance' => $u->wallet?->balance ?? 0, 'total' => AdCampaign::where('telegram_user_id', $u->id)->count()];
    }

    private function people(Request $r): array
    {
        $q = $this->range(TelegramUser::with('wallet'), $r, 'created_at');
        if ($r->filled('q')) {
            $this->userSearch($q, $r->q);
        }

        return $q->latest('id')->paginate(20)->through(fn ($u) => $u->only(['id', 'telegram_id', 'first_name', 'last_name', 'username', 'phone', 'created_at']) + ['balance' => $u->wallet?->balance ?? 0])->toArray();
    }

    private function money(Request $r): array
    {
        $q = $this->range(WalletTransaction::with('telegramUser'), $r, 'created_at');
        if ($r->filled('type')) {
            $q->where('type', $r->type);
        }
        if ($r->filled('q')) {
            $q->whereHas('telegramUser', fn ($u) => $this->userSearch($u, $r->q));
        }
        $this->amounts($q, $r, 'amount');
        $totals = (clone $q)->selectRaw('type,SUM(amount) AS subtotal')->groupBy('type')->pluck('subtotal', 'type');

        return ['totals' => $totals] + $q->latest('id')->paginate(20)->through(fn ($t) => $t->only(['id', 'type', 'amount', 'balance_before', 'balance_after', 'description', 'created_at', 'ad_campaign_id']) + ['user' => $t->telegramUser->only(['id', 'telegram_id', 'first_name', 'last_name', 'username'])])->toArray();
    }

    private function credited(): Builder
    {
        return WalletTransaction::query()->where('type', 'deposit')->where('amount', '>', 0)
            ->whereHas('depositRequest', fn ($q) => $q->where('status', 'approved')
                ->whereColumn('deposit_requests.telegram_user_id', 'wallet_transactions.telegram_user_id')
                ->whereColumn('deposit_requests.amount', 'wallet_transactions.amount'));
    }

    private function paymentRow(WalletTransaction $t): array
    {
        return ['id' => $t->id, 'amount' => $t->amount, 'created' => $t->created_at,
            'tracking' => $t->depositRequest->tracking_code, 'trace' => $t->depositRequest->trace_number,
            'user' => $t->telegramUser->only(['id', 'telegram_id', 'username', 'first_name', 'last_name'])];
    }

    private function payments(Request $r): array
    {
        $q = $this->range($this->credited(), $r, 'created_at');
        $this->amounts($q, $r, 'amount');
        if ($r->filled('q')) {
            $q->where(function ($b) use ($r) {
                $b->whereHas('telegramUser', fn ($u) => $this->userSearch($u, $r->q))
                    ->orWhereHas('depositRequest', fn ($d) => $d->where(fn ($w) => $w->where('tracking_code', 'like', '%'.$r->q.'%')->orWhere('trace_number', 'like', '%'.$r->q.'%')));
                if (ctype_digit($r->q)) {
                    $b->orWhere('id', $r->q);
                }
            });
        }
        $q->with(['telegramUser', 'depositRequest'])->latest('created_at')->latest('id');
        if ($r->boolean('all')) {
            $rows = $q->limit(501)->get();
            abort_if($rows->count() > 500, 422, 'حداکثر ۵۰۰ واریزی؛ فیلترها را محدودتر کنید.');

            return ['data' => $rows->map(fn ($t) => $this->paymentRow($t))];
        }
        $sum = (int) (clone $q)->sum('amount');

        return ['sum' => $sum] + $q->paginate(20)->through(fn ($t) => $this->paymentRow($t))->toArray();
    }

    private function savePayments(Request $r): array
    {
        $v = $r->validate(['name' => 'required|string|max:85', 'ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer|min:1|distinct', 'expected' => 'required|integer|min:1']);
        $rows = $this->credited()->with(['telegramUser', 'depositRequest'])->whereIn('id', $v['ids'])->latest('id')->get()->map(fn ($t) => $this->paymentRow($t));
        $sum = $rows->sum('amount');
        abort_if(count($v['ids']) !== $rows->count() || $sum !== (int) $v['expected'], 409, 'واریزی‌ها تغییر کرده‌اند؛ فهرست را تازه و دوباره انتخاب کنید.');
        $snapshot = ['kind' => 'deposits', 'rows' => $rows, 'total' => $sum, 'payers' => $rows->pluck('user.id')->unique()->count()];
        $id = DB::table('admin_sales_reports')->insertGetId(['name' => 'واریزی | '.trim($v['name']), 'admin_id' => $this->admin, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);

        return ['id' => $id] + $snapshot;
    }

    private function reports(): \Illuminate\Database\Query\Builder
    {
        return DB::table('admin_sales_reports')->where('admin_id', $this->admin);
    }

    private function openReport(Request $r): array
    {
        $id = $r->validate(['id' => 'required|integer|min:1'])['id'];
        $record = $this->reports()->find($id);
        abort_unless($record, 404);

        return ['id' => $record->id, 'name' => $record->name, 'created_at' => $record->created_at] + json_decode($record->snapshot, true, 512, JSON_THROW_ON_ERROR);
    }

    private function deleteReport(Request $r): array
    {
        $id = $r->validate(['id' => 'required|integer|min:1'])['id'];
        abort_unless($this->reports()->where('id', $id)->delete(), 404);

        return ['ok' => true];
    }

    private function save(Request $r): array
    {
        $v = $r->validate(['name' => 'required|string|max:100', 'ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer|min:1|distinct', 'supply' => 'required|integer|between:0,1000000000000', 'ads' => 'required|integer|between:0,1000000000000', 'other' => 'required|integer|between:0,1000000000000', 'expected' => 'required|integer|min:1']);
        $rows = $this->sales()->whereIn('ad_campaigns.id', $v['ids'])->get()->map(fn ($c) => $this->row($c));
        $sales = $rows->sum('sale');
        abort_if(count($v['ids']) !== $rows->count() || $sales !== (int) $v['expected'], 409, 'اطلاعات فروش تغییر کرده. انتخاب‌ها را تازه کنید.');
        $cost = (int) $v['supply'] + (int) $v['ads'] + (int) $v['other'];
        $snapshot = ['rows' => $rows, 'sales' => $sales, 'cost' => $cost, 'profit' => $sales - $cost, 'customers' => $rows->pluck('user.id')->unique()->count(), 'supply' => $v['supply'], 'ads' => $v['ads'], 'other' => $v['other']];
        $id = DB::table('admin_sales_reports')->insertGetId(['name' => trim($v['name']), 'admin_id' => $this->admin, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);

        return ['id' => $id] + $snapshot;
    }
}
