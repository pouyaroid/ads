<div id="aiOptimizer" class="ai-opt">
    <div class="ai-opt-hero">
        <div class="ai-opt-hero-top">
            <div class="ai-opt-brand">
                <span class="ai-opt-spark" aria-hidden="true">✦</span>
                <div class="ai-opt-brand-text">
                    <h3>بهینه‌ساز هوش مصنوعی</h3>
                    <p>۳ پیشنهاد با یک درخواست</p>
                </div>
            </div>
            <div class="ai-opt-usage" data-ai="quota-box">
                <span>باقی‌مانده امروز</span>
                <strong data-ai="quota" aria-live="polite">در حال بررسی</strong>
            </div>
        </div>
        <button type="button" class="ai-opt-trigger" data-ai="toggle" aria-haspopup="dialog" aria-expanded="false" aria-controls="aiOptimizerPanel" disabled>
            <span>✨ بهینه‌سازی متن تبلیغ</span>
            <span class="ai-opt-arrow" aria-hidden="true">←</span>
        </button>
    </div>

    <div id="aiOptimizerPanel" class="ai-opt-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="aiOptimizerTitle">
        <button type="button" data-ai="backdrop" class="ai-opt-backdrop" tabindex="-1" aria-label="بستن بهینه‌ساز"></button>
        <section class="ai-opt-sheet" data-ai="sheet" tabindex="-1">
            <div class="ai-opt-sheet-head">
                <div class="ai-opt-sheet-heading">
                    <span class="ai-opt-spark ai-opt-spark-small" aria-hidden="true">✦</span>
                    <div>
                        <h3 id="aiOptimizerTitle">بهینه‌ساز هوش مصنوعی</h3>
                        <p>۳ متن پیشنهادی، یک درخواست</p>
                    </div>
                </div>
                <button type="button" class="ai-opt-close" data-ai="close" aria-label="بستن">×</button>
            </div>
            <div class="ai-opt-sheet-body" data-ai="sheet-body">
                <div class="ai-opt-quota-row">
                    <span>فرصت‌های امروز</span>
                    <strong data-ai="quota-sheet" aria-live="polite">در حال بررسی</strong>
                </div>

                <div class="ai-opt-draft-heading">
                    <label for="aiOptimizerDraft">متن اولیه تبلیغ</label>
                    <span data-ai="draft-counter" dir="ltr">۰ / ۱۶۰</span>
                </div>
                <textarea id="aiOptimizerDraft" data-ai="draft" class="ai-opt-draft" maxlength="160" rows="3" placeholder="متن یا ایده تبلیغ را بنویسید…"></textarea>

                <fieldset class="ai-opt-styles">
                    <legend>سبک دلخواه</legend>
                    <div class="ai-opt-style-grid">
                        <label><input type="radio" name="aiAdStyle" value="clickable" checked><span><span aria-hidden="true">🔥</span> کلیک‌خور</span></label>
                        <label><input type="radio" name="aiAdStyle" value="sales"><span><span aria-hidden="true">🎯</span> فروش‌محور</span></label>
                        <label><input type="radio" name="aiAdStyle" value="professional"><span><span aria-hidden="true">💎</span> حرفه‌ای</span></label>
                        <label><input type="radio" name="aiAdStyle" value="trust"><span><span aria-hidden="true">🤝</span> اعتمادساز</span></label>
                        <label><input type="radio" name="aiAdStyle" value="direct"><span><span aria-hidden="true">⚡</span> کوتاه و مستقیم</span></label>
                        <label><input type="radio" name="aiAdStyle" value="creative"><span><span aria-hidden="true">✨</span> خلاقانه</span></label>
                    </div>
                </fieldset>

                <button type="button" class="ai-opt-generate" data-ai="generate" disabled>تولید ۳ متن پیشنهادی</button>
                <p data-ai="message" class="ai-opt-message" role="status" aria-live="polite"></p>

                <div data-ai="results-section" class="ai-opt-results-section hidden">
                    <div class="ai-opt-results-heading">
                        <h4>پیشنهادهای هوش مصنوعی</h4>
                        <span>یکی را انتخاب کنید</span>
                    </div>
                    <div data-ai="results" class="ai-opt-results" aria-live="polite"></div>
                </div>
                <p class="ai-opt-footer">متن تبلیغ فقط با انتخاب یکی از پیشنهادها جایگزین می‌شود.</p>
            </div>
        </section>
    </div>
</div>
