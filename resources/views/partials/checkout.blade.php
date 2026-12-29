<style>
.plan-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:14px 0}
.plan-tile{position:relative;text-align:right;font:inherit;color:inherit;min-width:0;background:linear-gradient(145deg,#ffffff09,transparent),#121923;border:1px solid #ffffff21;border-radius:15px;padding:13px 10px 12px;cursor:pointer;line-height:1.75;transition:background .15s,border-color .15s}
.plan-tile span,.plan-tile b,.plan-tile small{display:block;overflow-wrap:anywhere}
.plan-tile span{font-size:13px;color:var(--tone);font-weight:700;padding-left:13px}
.plan-tile b{font-size:clamp(13px,3.8vw,16px);margin-top:5px}
.plan-tile small{color:#acbbcc;font-size:11px}
.plan-tile::after{content:'';position:absolute;left:9px;top:15px;width:13px;height:13px;border:1px solid #68778c;border-radius:50%}
.plan-tile[aria-pressed=true]{background:#113440;border-color:#45d7ed;box-shadow:0 0 0 1px #45d7ed42}
.plan-tile[aria-pressed=true]::after{content:'✓';background:#5adbed;border-color:#5adbed;color:#092332;text-align:center;line-height:13px;font-size:11px}
.plan-tile:disabled{opacity:.55;cursor:default}
.pay-summary,.pay-slip{background:#101720;border:1px solid #ffffff15;padding:14px;border-radius:15px;font-size:13px;line-height:2;margin:16px 0}
.pay-summary div{display:flex;justify-content:space-between;gap:7px;flex-wrap:wrap}
.pay-summary div:last-child{border-top:1px solid #ffffff1a;padding-top:8px;margin-top:8px;color:#58dfec}
.pay-slip strong{display:block;font-size:21px;color:#6be0ec;text-align:center;overflow-wrap:anywhere}
.pay-slip [dir=ltr]{text-align:center;user-select:all;letter-spacing:1px;font-size:17px}
.pay-secondary{background:transparent;color:#9be2fc;border:1px solid #85cafa42;font:inherit;cursor:pointer;border-radius:12px;width:100%;padding:11px;margin-top:12px}
#receiptPage,#campaignBudgetPage{padding-bottom:100px}
#receiptPage input{font-size:13px}
#receiptPage button:disabled,#campaignBudgetPage button:disabled{opacity:.6}
@media(max-width:345px){.plan-grid{gap:6px}.plan-tile{padding:10px 6px}.plan-tile span{font-size:12px}}
</style>
<section id="receiptPage" class="hidden">
    <button class="back-btn" id="receiptBack" type="button">→ ذخیره و بازگشت به تبلیغات من</button>
    <div class="panel">
        <h2>تکمیل پرداخت تبلیغ</h2>
        <p id="receiptTitle" class="description"></p>
        <div class="pay-slip">
            <div style="text-align:center">مبلغ این درخواست</div>
            <strong id="receiptAmount"></strong>
            <div dir="ltr" id="receiptCard"></div>
            <div style="text-align:center" id="receiptOwner"></div>
            <button type="button" class="pay-secondary" id="receiptCopy">کپی شماره کارت</button>
        </div>
        <div id="receiptCode" class="hint"></div>
        <p class="description">فقط مبلغ بالا را به تومان واریز کنید. اگر قبلاً پرداخت کرده‌اید دوباره واریز نکنید و تصویر رسید همان پرداخت را بفرستید.</p>
        <div class="hint">با زدن دکمه زیر، ربات برایتان پیام می‌فرستد. عکس رسید را در پاسخ به همان پیام بفرستید.</div>
        <div id="receiptError" role="alert" class="error-message"></div>
        <button type="button" class="primary-btn" id="receiptSubmit" data-bot="{{ ltrim(config('services.telegram.bot_username') ?: 'ads_bamabot', '@') }}">ارسال رسید در تلگرام</button>
        <button type="button" id="receiptCancel" class="pay-secondary">پرداخت نکرده‌ام، بازگشت به پیش‌نویس</button>
    </div>
</section>
