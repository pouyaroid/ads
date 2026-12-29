<?php

namespace App\Services;

use App\Models\AdCampaign;
use Illuminate\Support\Facades\Storage;

final class CampaignCard
{
    private static function units(string $s): int
    {
        return intdiv(strlen(mb_convert_encoding($s, 'UTF-16LE', 'UTF-8')), 2);
    }

    private static function fit(string $s, int $max): string
    {
        if (self::units($s) <= $max) {
            return $s;
        }
        $s = mb_substr($s, 0, max(0, $max - 1));
        while (self::units($s) > $max - 1) {
            $s = mb_substr($s, 0, -1);
        }

        return $s.'…';
    }

    public static function controls(AdCampaign $campaign, ?int $depositId = null): array
    {
        $suffix = $depositId ? '_cp_'.$depositId : '';

        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => '✅ تأیید',
                        'callback_data' => 'campaign_approve_'.$campaign->id.$suffix,
                    ],
                    [
                        'text' => '❌ رد',
                        'callback_data' => 'campaign_reject_'.$campaign->id.$suffix,
                    ],
                ],
                [
                    [
                        'text' => '🚀 در حال اجرا',
                        'callback_data' => 'campaign_active_'.$campaign->id.$suffix,
                    ],
                    [
                        'text' => '🏁 تکمیل‌شده',
                        'callback_data' => 'campaign_completed_'.$campaign->id.$suffix,
                    ],
                ],
            ],
        ];
    }

    public static function send(TelegramService $bot, int|string $admin, AdCampaign $c, ?array $keyboard = null, string $payment = ''): array
    {
        $u = $c->telegramUser;
        $type = ['channel' => 'کانال', 'users' => 'کاربران', 'bot' => 'ربات', 'search' => 'جستجو'][$c->target_type] ?? $c->target_type;
        $photo = $c->image_path && Storage::disk('public')->exists($c->image_path);
        $limit = $photo ? 900 : 3800;
        $name = self::fit(trim($u->first_name.' '.$u->last_name), 48);
        $username = $u->username ? '@'.$u->username : '';
        $heading = "📢 کمپین #{$c->id} • {$type}\n📌 ".self::fit($c->title ?? '', 85)."\n👤 {$name} {$username}\nشناسه {$u->telegram_id} • {$u->phone}\n💰 بودجه ".number_format($c->budget)." تومان\n".$payment;
        $targets = $c->targets->pluck('target_username')->implode('، ');
        $details = $c->target_type === 'search' ? 'مقصد '.($c->targets->first()?->target_type === 'bot' ? 'ربات' : 'کانال')." {$targets}\n🔎 ".$c->keywords->pluck('keyword')->implode('، ') :
            "📝 {$c->ad_text}\n🔗 {$c->destination_url}\n".($c->audience ? '👥 '.UserAudience::summary($c->audience)."\n" : '').'🎯 اهداف ('.$c->targets->count().') '.$targets;
        $text = $heading.$details;
        if (self::units($text) > $limit && $c->target_type !== 'search') {
            $text = $heading.'🎯 تعداد اهداف '.$c->targets->count()."\n📝 {$c->ad_text}\n🔗 ".self::fit($c->destination_url ?? '', 125)."\n".UserAudience::summary($c->audience)."\n".$targets;
        }
        if (self::units($text) > $limit) {
            $tail = "\n📋 جزئیات کامل در پنل ادمین • #{$c->id}";
            $text = self::fit($text, $limit - self::units($tail)).$tail;
        }
        if ($photo) {
            return $bot->sendPhotoFile($admin, Storage::disk('public')->path($c->image_path), $text, $keyboard);
        }

        return $bot->sendMessage($admin, $text, $keyboard);
    }
}
