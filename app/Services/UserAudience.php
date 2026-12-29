<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class UserAudience
{
    public const COUNTRIES = ['DE' => 'آلمان', 'FR' => 'فرانسه', 'GB' => 'انگلیس', 'US' => 'آمریکا', 'TR' => 'ترکیه', 'FI' => 'فنلاند', 'CA' => 'کانادا'];

    public const LANGUAGES = ['fa' => 'فارسی', 'en' => 'انگلیسی'];

    public const DEVICES = ['all' => 'همه دستگاه‌ها', 'android' => 'اندروید', 'ios' => 'آیفون', 'mobile' => 'موبایل', 'desktop' => 'کامپیوتر'];

    public static function rules(bool $users): array
    {
        if (! $users) {
            return ['audience' => ['missing']];
        }

        return [
            'audience' => ['required', 'array:country_codes,language_codes,device'],
            'audience.country_codes' => ['required', 'array', 'list', 'min:1', 'max:7'],
            'audience.country_codes.*' => ['required', 'string', 'distinct:strict', Rule::in(array_keys(self::COUNTRIES))],
            'audience.language_codes' => ['required', 'array', 'list', 'min:1', 'max:2'],
            'audience.language_codes.*' => ['required', 'string', 'distinct:strict', Rule::in(array_keys(self::LANGUAGES))],
            'audience.device' => ['required', 'string', Rule::in(array_keys(self::DEVICES))],
            'targets' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'targets.*' => ['required', 'string', 'distinct:ignore_case', 'regex:/^@[a-zA-Z0-9_]{5,32}$/D'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120', 'dimensions:min_width=640,min_height=360'],
            'title' => ['required', 'string', 'min:3', 'max:100', static function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 128) {
                    $fail('نام کمپین برای تلگرام طولانی است. نام کوتاه‌تری انتخاب کنید.');
                }
            }],
            'destination_url' => ['required', 'string', 'max:256', 'regex:~^(?:@[a-zA-Z0-9_]{5,32}|https?://\\S+)$~D'],
        ];
    }

    public static function target(?array $audience, array $channels): array
    {
        $rules = self::rules(true);
        unset($rules['destination_url'],$rules['title'],$rules['image']);
        Validator::make(['audience' => $audience, 'targets' => $channels], $rules)->validate();
        $target = ['type' => 'users', 'channel_ids' => $channels, 'country_codes' => $audience['country_codes'], 'language_codes' => $audience['language_codes']];
        if ($audience['device'] !== 'all') {
            $target['device'] = $audience['device'];
        }

        return $target;
    }

    public static function summary(?array $audience): string
    {
        if (! $audience) {
            return '';
        }
        $countries = array_map(fn ($code) => self::COUNTRIES[$code] ?? '—', $audience['country_codes']);
        $languages = array_map(fn ($code) => self::LANGUAGES[$code] ?? '—', $audience['language_codes']);

        return implode(' · ', [implode('، ', $countries), implode(' و ', $languages), self::DEVICES[$audience['device']] ?? '—']);
    }
}
