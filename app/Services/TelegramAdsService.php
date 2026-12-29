<?php

namespace App\Services;

use App\Models\AdCampaign;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class TelegramAdsService
{
    private string $baseUrl;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            config('services.telegram_ads.base_url'),
            '/'
        );

        $this->token = (string) config('services.telegram_ads.token');

        if (empty($this->token)) {
            throw new RuntimeException(
                'Telegram Ads API token is not configured.'
            );
        }
    }

    /**
     * ساخت اطلاعات موردنیاز createAd بدون ارسال درخواست به API
     */
    public function buildCreateAdPayload(AdCampaign $campaign): array
    {
        $campaign->loadMissing(['targets', 'keywords']);

        $title = trim((string) $campaign->title);

        if ($title === '' || strlen($title) > 128) {
            throw new RuntimeException(
                'عنوان کمپین باید بین ۱ تا ۱۲۸ بایت باشد.'
            );
        }

        $targetRows = $campaign->targets;

        if ($targetRows->isEmpty()) {
            throw new RuntimeException(
                'برای این کمپین هیچ مخاطبی ثبت نشده است.'
            );
        }

        $payload = [
            'title' => $title,
            'is_paused' => true,
            'return_target' => true,
        ];

        switch ($campaign->target_type) {
            case 'users':
            case 'channel':
                $channelIds = $targetRows
                    ->where('target_type', 'channel')
                    ->pluck('target_username')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (empty($channelIds) || count($channelIds) > 100) {
                    throw new RuntimeException(
                        'فهرست کانال‌های هدف معتبر نیست.'
                    );
                }

                $payload['placement'] = 'channel_post';
                $payload['target'] = $campaign->target_type === 'users'
                    ? UserAudience::target($campaign->audience, $channelIds)
                    : [
                    'type' => 'channels',
                    'channel_ids' => $channelIds,
                ];

                $payload['promote_url'] = $this->normalizePromoteUrl(
                    $campaign->destination_url
                );

                $payload['text'] = preg_replace('/\s+/u', ' ', trim((string) $campaign->ad_text));

                if (
                    $payload['text'] === '' ||
                    mb_strlen($payload['text']) > 160
                ) {
                    throw new RuntimeException(
                        'متن تبلیغ باید بین ۱ تا ۱۶۰ کاراکتر باشد.'
                    );
                }

                // تصویر کانال در مرحله بعد بارگذاری و به photo_id تبدیل می‌شود.
               if (!empty($campaign->image_path)) {
    $payload['photo_id'] = $this->uploadAdPhoto($campaign);
    $payload['cpm'] = 0.18;
} else {
    $payload['cpm'] = 0.1;
}

break;
            case 'bot':
                $botIds = $targetRows
                    ->where('target_type', 'bot')
                    ->pluck('target_username')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (empty($botIds) || count($botIds) > 100) {
                    throw new RuntimeException(
                        'فهرست ربات‌های هدف معتبر نیست.'
                    );
                }

                $payload['placement'] = 'bot_banner';
                $payload['target'] = [
                    'type' => 'bots',
                    'bot_ids' => $botIds,
                ];

                $payload['promote_url'] = $this->normalizePromoteUrl(
                    $campaign->destination_url
                );

                $payload['text'] = preg_replace('/\s+/u', ' ', trim((string) $campaign->ad_text));

                if (
                    $payload['text'] === '' ||
                    mb_strlen($payload['text']) > 160
                ) {
                    throw new RuntimeException(
                        'متن تبلیغ باید بین ۱ تا ۱۶۰ کاراکتر باشد.'
                    );
                }

                // Telegram Ads برای bot_banner عکس کمپین را نمی‌پذیرد.
                $payload['cpm'] = 0.1;
                break;

            case 'search':
                $keywords = $campaign->keywords
                    ->pluck('keyword')
                    ->map(fn ($keyword) => trim((string) $keyword))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (empty($keywords) || count($keywords) > 10) {
                    throw new RuntimeException(
                        'تعداد کلمات کلیدی باید بین ۱ تا ۱۰ باشد.'
                    );
                }

                $destination = $targetRows->first();

                if (!$destination || !in_array(
                    $destination->target_type,
                    ['channel', 'bot'],
                    true
                )) {
                    throw new RuntimeException(
                        'مقصد تبلیغ جست‌وجو معتبر نیست.'
                    );
                }

                $payload['placement'] = 'search_result';
                $payload['target'] = [
                    'type' => 'search',
                    'search_queries' => $keywords,
                ];

                $payload['promote_url'] = $this->normalizePromoteUrl(
                    $destination->target_username
                );

                $payload['cpm'] = 0.1;
                break;

            default:
                throw new RuntimeException(
                    'نوع کمپین برای Telegram Ads پشتیبانی نمی‌شود.'
                );
        }

        return $payload;
    }

    /**
     * تبدیل @username به لینک تلگرام
     */
    private function normalizePromoteUrl(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            throw new RuntimeException(
                'لینک مقصد تبلیغ مشخص نشده است.'
            );
        }

        if (preg_match('/^@[a-zA-Z0-9_]{5,32}$/', $value)) {
            $value = 'https://t.me/' . ltrim($value, '@');
        }

        if (
            strlen($value) > 256 ||
            !filter_var($value, FILTER_VALIDATE_URL) ||
            !in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true)
        ) {
            throw new RuntimeException(
                'لینک مقصد تبلیغ معتبر نیست.'
            );
        }

        return $value;
    }
    
    /**
     * آپلود تصویر کمپین در Telegram Ads و دریافت photo_id
     */
   
public function uploadAdPhoto(AdCampaign $campaign): string
{
    if (empty($campaign->image_path)) {
        throw new RuntimeException('تصویری برای این کمپین ثبت نشده است.');
    }

    $disk = Storage::disk('public');
    $filePath = $disk->path($campaign->image_path);

    if (!is_file($filePath) || !is_readable($filePath)) {
        throw new RuntimeException('فایل تصویر کمپین در سرور پیدا نشد.');
    }

    $imageInfo = @getimagesize($filePath);

    if (!$imageInfo) {
        throw new RuntimeException('فایل تصویر معتبر نیست.');
    }

    $mime = $imageInfo['mime'] ?? '';

    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        throw new RuntimeException('فرمت تصویر باید JPEG یا PNG باشد.');
    }

    $width = (int) $imageInfo[0];
    $height = (int) $imageInfo[1];

    if ($width < 640 || $height < 1) {
        throw new RuntimeException('ابعاد تصویر برای Telegram Ads کافی نیست.');
    }

    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecreatetruecolor')) {
        throw new RuntimeException('امکانات پردازش تصویر GD روی سرور در دسترس نیست.');
    }

    $source = $mime === 'image/jpeg'
        ? @imagecreatefromjpeg($filePath)
        : @imagecreatefrompng($filePath);

    if (!$source) {
        throw new RuntimeException('خواندن تصویر برای تبدیل ۱۶:۹ ناموفق بود.');
    }

    $tempPath = null;
    $output = null;

    try {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        $targetRatio = 16 / 9;
        $sourceRatio = $sourceWidth / $sourceHeight;

                $unit = min(
            intdiv($sourceWidth, 16),
            intdiv($sourceHeight, 9)
        );

        if ($unit < 40) {
            throw new RuntimeException(
                'ابعاد تصویر برای ساخت خروجی ۱۶:۹ با عرض حداقل ۶۴۰ پیکسل کافی نیست.'
            );
        }

        $cropWidth = $unit * 16;
        $cropHeight = $unit * 9;

        $sourceX = (int) floor(($sourceWidth - $cropWidth) / 2);
        $sourceY = (int) floor(($sourceHeight - $cropHeight) / 2);

        $outputWidth = $cropWidth;
        $outputHeight = $cropHeight;

        if ($outputWidth < 640 || $outputHeight < 1) {
            throw new RuntimeException('عرض تصویر پس از تبدیل نباید کمتر از ۶۴۰ پیکسل باشد.');
        }

        $output = imagecreatetruecolor($outputWidth, $outputHeight);

        if (!$output) {
            throw new RuntimeException('ساخت تصویر خروجی ناموفق بود.');
        }

        $white = imagecolorallocate($output, 255, 255, 255);
        imagefill($output, 0, 0, $white);

        if (!imagecopyresampled(
            $output,
            $source,
            0,
            0,
            $sourceX,
            $sourceY,
            $outputWidth,
            $outputHeight,
            $cropWidth,
            $cropHeight
        )) {
            throw new RuntimeException('تبدیل تصویر به نسبت ۱۶:۹ ناموفق بود.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'ads-bama-');

        if ($tempPath === false) {
            throw new RuntimeException('ساخت فایل موقت تصویر ناموفق بود.');
        }

        if (!imagejpeg($output, $tempPath, 88)) {
            throw new RuntimeException('ذخیره نسخه JPEG تصویر ناموفق بود.');
        }

        $outputSize = filesize($tempPath);

        if ($outputSize === false || $outputSize > 5 * 1024 * 1024) {
            throw new RuntimeException('حجم تصویر تبدیل‌شده بیشتر از ۵ مگابایت است.');
        }

        $file = fopen($tempPath, 'rb');

        if ($file === false) {
            throw new RuntimeException('باز کردن تصویر تبدیل‌شده امکان‌پذیر نیست.');
        }

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->timeout(60)
                ->attach('file', $file, 'telegram-ads-image.jpg')
                ->post($this->baseUrl . '/uploadAdPhoto');

            $response->throw();

            $data = $response->json();

            if (!is_array($data) || !($data['ok'] ?? false)) {
                $error = $data['error']
                    ?? $data['description']
                    ?? 'Unknown API error';

                throw new RuntimeException(
                    'Telegram Ads photo upload error: ' . $error
                );
            }

            $result = $data['result'] ?? [];
            $photoId = $result['photo_id'] ?? null;

            if (!is_string($photoId) || $photoId === '') {
                throw new RuntimeException(
                    'Telegram Ads شناسه photo_id را برنگرداند.'
                );
            }

            return $photoId;
        } finally {
            fclose($file);
        }
    } finally {
        if ($tempPath && is_file($tempPath)) {
            @unlink($tempPath);
        }
    }
}



    /**
     * ارسال درخواست به Telegram Ads API
     */
        public function request(
        string $method,
        array $payload = [],
        ?string $idempotencyKey = null
    ): array {
        $request = Http::baseUrl($this->baseUrl)
            ->withToken($this->token)
            ->acceptJson()
            ->asJson()
            ->timeout(60);

        if ($idempotencyKey !== null) {
            $request = $request->withHeaders([
                'Idempotency-Key' => $idempotencyKey,
            ]);
        }

        $response = $request->post(
            '/' . ltrim($method, '/'),
            $payload
        );

        $data = $response->json();

        if (!$response->successful() || !is_array($data) || !($data['ok'] ?? false)) {
            $error = $data['error']
                ?? $data['description']
                ?? $response->body()
                ?? 'Unknown API error';

            throw new RuntimeException(
                'Telegram Ads API error: ' . $error
            );
        }

        return $data['result'] ?? [];
    }
}
