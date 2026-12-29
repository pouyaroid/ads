<style>
#userAudience { --accent:#54ddf7; margin-bottom:18px }
#userAudience fieldset {border:0;min-width:0;padding:0;margin:0 0 18px}
#userAudience legend {font-size:14px;font-weight:700;padding:0;margin-bottom:9px}
#userAudience .ua-options {display:flex;flex-wrap:wrap;gap:7px}
#userAudience label {position:relative;flex:1 0 auto;cursor:pointer}
#userAudience input {position:absolute;opacity:0;width:100%;height:100%;inset:0;margin:0;cursor:pointer}
#userAudience label span {display:flex;justify-content:center;align-items:center;gap:5px;border:1px solid #ffffff24;border-radius:12px;padding:8px 10px;min-height:42px;font-size:13px;color:#c5cfdd}
#userAudience input:checked + span {color:#baf6ff;border-color:#37cbed99;background:#17b7db1f}
#userAudience input:checked + span::before {content:'✓';color:var(--accent);font-weight:bold}
#userAudience input:focus-visible + span {outline:2px solid white}
#userAudience #audienceAll {background:none;border:0;color:var(--accent);font:inherit;font-size:12px;cursor:pointer;padding:6px}
#userAudience .ua-note,#audiencePreview {font-size:13px;line-height:2;color:#bfd0e4;background:#72aeff0d;border-radius:12px;padding:10px 12px;margin:12px 0}
#userAudience .ua-note strong {display:block;color:white}
</style>
<div id="userAudience" class="hidden">
    <h2>مخاطب تبلیغ شما کیست؟</h2>
    <p class="description">حداقل یک کشور، یک زبان و یک کانال انتخاب کنید.</p>
    @foreach (['country_codes'=>['کشورها',\App\Services\UserAudience::COUNTRIES], 'language_codes'=>['زبان تلگرام',\App\Services\UserAudience::LANGUAGES], 'device'=>['دستگاه مخاطبان',\App\Services\UserAudience::DEVICES]] as $group => [$label,$options])
        <fieldset>
            <legend>{{ $label }}
                @if ($group === 'country_codes')
                    <button id="audienceAll" type="button">انتخاب همه</button>
                @endif
            </legend>
            <div class="ua-options">
            @foreach ($options as $code => $name)
                <label>
                    <input type="{{ $group === 'device' ? 'radio' : 'checkbox' }}" name="ua_{{ $group }}" value="{{ $code }}" data-label="{{ $name }}" @checked($group !== 'device' || $code === 'all')>
                    <span>@if ($group === 'country_codes'){{ ['DE'=>'🇩🇪','FR'=>'🇫🇷','GB'=>'🇬🇧','US'=>'🇺🇸','TR'=>'🇹🇷','FI'=>'🇫🇮','CA'=>'🇨🇦'][$code] }} @endif{{ $name }}</span>
                </label>
            @endforeach
            </div>
        </fieldset>
    @endforeach
    <div class="ua-note"><strong>مخاطبان کدام کانال‌ها؟</strong>تبلیغ شما ممکن است هنگام خواندن کانال‌های دیگر هم به مخاطبان این کانال‌ها نمایش داده شود. حداکثر ۱۰۰ کانال انتخاب کنید.</div>
    <div id="uaBankSlot"></div>
</div>
