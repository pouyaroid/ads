/* AI optimizer for the shared channel/bot advertising text step. */
(() => {
    'use strict';

    window.AdTextOptimizer = {
        mount({ textInput, initData, getTargetType, formatNumber }) {
            const root = document.getElementById('aiOptimizer');
            if (!root || !textInput) return null;

            const card = root.querySelector('[data-ai="quota-box"]');
            const panel = document.getElementById('aiOptimizerPanel');
            const toggle = root.querySelector('[data-ai="toggle"]');
            const sheet = root.querySelector('[data-ai="sheet"]');
            const sheetBody = root.querySelector('[data-ai="sheet-body"]');
            const closeButton = root.querySelector('[data-ai="close"]');
            const backdrop = root.querySelector('[data-ai="backdrop"]');
            const draftInput = root.querySelector('[data-ai="draft"]');
            const draftCounter = root.querySelector('[data-ai="draft-counter"]');
            const generate = root.querySelector('[data-ai="generate"]');
            const quotaLabel = root.querySelector('[data-ai="quota"]');
            const sheetQuota = root.querySelector('[data-ai="quota-sheet"]');
            const message = root.querySelector('[data-ai="message"]');
            const resultsSection = root.querySelector('[data-ai="results-section"]');
            const results = root.querySelector('[data-ai="results"]');
            const styleInputs = Array.from(root.querySelectorAll('input[name="aiAdStyle"]'));

            if (![card, panel, toggle, sheet, sheetBody, closeButton, backdrop, draftInput,
                draftCounter, generate, quotaLabel, sheetQuota, message, resultsSection, results].every(Boolean)
                || styleInputs.length === 0) return null;

            const base = '/api/telegram/mini-app/ai-optimizer';
            let generation = 0;
            let quota = null;
            let enabled = false;
            let busy = false;
            let refreshing = false;
            let active = false;
            let statusState = 'loading';
            let opened = false;
            let previousOverflow = '';
            let sourceMain = null;
            let lastChecked = 0;
            let generated = false;

            function note(text, error = false) {
                message.textContent = text;
                message.dataset.error = String(error);
            }

            function validDraft() {
                const text = draftInput.value.trim();
                return text.length > 0 && text.length <= 160;
            }

            function canGenerate() {
                return active && opened && enabled && !!quota
                    && (quota.unlimited || quota.remaining > 0)
                    && validDraft() && !busy && !refreshing;
            }

            function updateControls() {
                toggle.disabled = !active;
                generate.disabled = !canGenerate();
                generate.textContent = busy
                    ? 'در حال تولید متن…'
                    : generated ? 'تولید دوباره ۳ متن پیشنهادی' : 'تولید ۳ متن پیشنهادی';
                draftInput.disabled = busy;
                for (const input of styleInputs) input.disabled = busy;
                results.querySelectorAll('button').forEach(button => { button.disabled = busy; });
                draftCounter.textContent = formatNumber(draftInput.value.length) + ' / ۱۶۰';

                let label;
                let detailed;
                let state = statusState;
                if (statusState === 'error') {
                    label = 'خطای اتصال';
                    detailed = 'بررسی سهمیه ناموفق بود';
                } else if (statusState === 'unavailable') {
                    label = 'غیرفعال';
                    detailed = 'بهینه‌ساز غیرفعال است';
                } else if (!quota) {
                    label = 'در حال بررسی';
                    detailed = 'در حال بررسی سهمیه…';
                } else if (quota.unlimited) {
                    label = 'نامحدود';
                    detailed = 'نامحدود (ادمین)';
                } else {
                    label = formatNumber(quota.remaining) + ' از ' + formatNumber(quota.daily_limit);
                    detailed = label + ' درخواست باقی‌مانده';
                    if (quota.remaining === 0) state = 'empty';
                }
                quotaLabel.textContent = label;
                sheetQuota.textContent = detailed;
                card.dataset.state = state;
            }

            function applyQuota(value) {
                if (value && typeof value.unlimited === 'boolean' &&
                    (value.unlimited || (Number.isInteger(value.remaining) && value.remaining >= 0
                        && Number.isInteger(value.daily_limit) && value.daily_limit >= value.remaining))) {
                    quota = value;
                } else {
                    quota = null;
                }
                updateControls();
            }

            function clearResults() {
                results.replaceChildren();
                resultsSection.classList.add('hidden');
                generated = false;
            }

            function setOpen(value, restoreFocus = true) {
                if (value === opened) return;
                opened = value;
                panel.classList.toggle('hidden', !opened);
                toggle.setAttribute('aria-expanded', String(opened));
                if (opened) {
                    previousOverflow = document.body.style.overflow;
                    document.body.style.overflow = 'hidden';
                    sheetBody.scrollTop = 0;
                    sheet.focus({ preventScroll: true });
                } else {
                    document.body.style.overflow = previousOverflow;
                    if (restoreFocus && active) toggle.focus({ preventScroll: true });
                }
                updateControls();
            }

            function prepareDraft() {
                if (busy) return;
                const current = textInput.value;
                if (sourceMain !== current) {
                    sourceMain = current;
                    draftInput.value = current;
                    clearResults();
                }
            }

            async function post(url, body) {
                const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
                const timeout = controller ? setTimeout(() => controller.abort(), url.endsWith('/status') ? 10000 : 35000) : null;
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                        body: JSON.stringify({ init_data: initData || '', ...body }),
                        ...(controller ? { signal: controller.signal } : {}),
                    });
                    let data;
                    try { data = await response.json(); } catch (_) { data = null; }
                    return { response, data };
                } finally {
                    if (timeout !== null) clearTimeout(timeout);
                }
            }

            function showStatusNote() {
                if (statusState === 'unavailable') {
                    note('بهینه‌ساز در حال حاضر فعال نیست. می‌توانید متن را دستی بنویسید.', true);
                } else if (quota && !quota.unlimited && quota.remaining === 0) {
                    note('سهمیه امروز تمام شده است. از فردا دوباره ۲ درخواست خواهید داشت.');
                } else if (statusState === 'ready') {
                    note('');
                }
            }

            async function refreshStatus(ticket, preserveNote = false) {
                if (refreshing) return;
                refreshing = true;
                statusState = 'loading';
                updateControls();
                try {
                    const { response, data } = await post(base + '/status', {});
                    if (!active || ticket !== generation) return;
                    if (!response.ok || !data?.success) {
                        enabled = false;
                        quota = null;
                        statusState = 'error';
                        if (!preserveNote) {
                            note(response.status === 401
                                ? 'نشست شما معتبر نیست. مینی‌اپ را از تلگرام دوباره باز کنید.'
                                : 'بررسی وضعیت بهینه‌ساز ناموفق بود. (HTTP ' + response.status + ')', true);
                        }
                        return;
                    }
                    enabled = data.enabled === true;
                    statusState = enabled ? 'ready' : 'unavailable';
                    applyQuota(data.quota);
                    if (enabled && !quota) {
                        enabled = false;
                        statusState = 'error';
                        if (!preserveNote) note('سهمیه دریافتی معتبر نبود. پنجره را ببندید و دوباره باز کنید.', true);
                        return;
                    }
                    lastChecked = Date.now();
                    if (!preserveNote) showStatusNote();
                } catch (_) {
                    if (!active || ticket !== generation) return;
                    enabled = false;
                    quota = null;
                    statusState = 'error';
                    if (!preserveNote) note('ارتباط برقرار نشد. پنجره را ببندید و دوباره باز کنید.', true);
                } finally {
                    if (ticket === generation) {
                        refreshing = false;
                        updateControls();
                    }
                }
            }

            function validSuggestion(value) {
                return typeof value === 'string' && value.trim().length > 0 && value.length <= 160;
            }

            function showResults(suggestions, ticket) {
                clearResults();
                for (const suggestion of suggestions) {
                    const resultCard = document.createElement('article');
                    resultCard.className = 'ai-opt-result';
                    const text = document.createElement('p');
                    text.textContent = suggestion;
                    const actions = document.createElement('div');
                    actions.className = 'ai-opt-result-actions';
                    const length = document.createElement('small');
                    length.dir = 'ltr';
                    length.textContent = formatNumber(suggestion.length) + ' / ۱۶۰';
                    const use = document.createElement('button');
                    use.type = 'button';
                    use.className = 'ai-opt-use';
                    use.textContent = 'استفاده از متن';
                    use.addEventListener('click', () => {
                        if (!active || busy || ticket !== generation || !validSuggestion(suggestion)) return;
                        textInput.value = suggestion;
                        sourceMain = suggestion;
                        textInput.dispatchEvent(new Event('input', { bubbles: true }));
                        setOpen(false);
                        note('');
                        textInput.scrollIntoView?.({ block: 'nearest', behavior: 'smooth' });
                    });
                    actions.append(length, use);
                    resultCard.append(text, actions);
                    results.append(resultCard);
                }
                generated = true;
                resultsSection.classList.remove('hidden');
                if (opened) resultsSection.scrollIntoView?.({ block: 'start', behavior: 'smooth' });
            }

            toggle.addEventListener('click', () => {
                if (!active) return;
                prepareDraft();
                setOpen(true);
                if (!busy && !refreshing && (statusState !== 'ready' || !quota
                    || (!quota.unlimited && quota.remaining === 0) || Date.now() - lastChecked > 60000)) {
                    refreshStatus(generation, generated);
                } else if (!busy && !generated && statusState === 'ready') {
                    showStatusNote();
                }
            });
            closeButton.addEventListener('click', () => setOpen(false));
            backdrop.addEventListener('click', () => setOpen(false));
            draftInput.addEventListener('input', () => {
                clearResults();
                if (statusState === 'ready') showStatusNote();
                updateControls();
            });
            for (const input of styleInputs) {
                input.addEventListener('change', () => {
                    clearResults();
                    if (statusState === 'ready') showStatusNote();
                    updateControls();
                });
            }

            document.addEventListener('keydown', event => {
                if (!opened) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    setOpen(false);
                } else if (event.key === 'Tab') {
                    const focusables = Array.from(sheet.querySelectorAll('button, textarea, input'))
                        .filter(el => !el.disabled && el.tabIndex >= 0 && el.offsetParent !== null);
                    if (!focusables.length) return;
                    const first = focusables[0];
                    const last = focusables[focusables.length - 1];
                    if (event.shiftKey && (document.activeElement === first || document.activeElement === sheet)) {
                        event.preventDefault(); last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault(); first.focus();
                    }
                }
            });

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && active && !busy && !refreshing) {
                    refreshStatus(generation, generated);
                }
            });

            generate.addEventListener('click', async () => {
                if (!canGenerate()) return;
                const text = draftInput.value.trim();
                const style = styleInputs.find(input => input.checked)?.value;
                const targetType = getTargetType();
                if (!style || !['channel', 'bot'].includes(targetType)) return;

                const ticket = generation;
                busy = true;
                draftInput.blur();
                note('در حال ساخت ۳ پیشنهاد…');
                updateControls();

                try {
                    const { response, data } = await post(base, { text, style, target_type: targetType });
                    if (!active || ticket !== generation) return;
                    applyQuota(data?.quota);
                    if (!response.ok || !data?.success) {
                        note(data?.message || 'خطا در دریافت پیشنهادها. متن اصلی شما محفوظ است.', true);
                        if (!quota) refreshStatus(ticket, true);
                        return;
                    }
                    const suggestions = data.suggestions;
                    if (!Array.isArray(suggestions) || suggestions.length !== 3 ||
                        !suggestions.every(validSuggestion) || new Set(suggestions).size !== 3) {
                        note('پاسخ دریافتی معتبر نبود. متن اصلی شما محفوظ است.', true);
                        if (!quota) refreshStatus(ticket, true);
                        return;
                    }
                    lastChecked = Date.now();
                    showResults(suggestions, ticket);
                    note('یکی از سه پیشنهاد را انتخاب کنید.');
                    if (!quota) refreshStatus(ticket, true);
                } catch (_) {
                    if (!active || ticket !== generation) return;
                    note('ارتباط قطع شد. متن اصلی شما محفوظ است.', true);
                    quota = null;
                    refreshStatus(ticket, true);
                } finally {
                    if (ticket === generation) {
                        busy = false;
                        updateControls();
                    }
                }
            });

            return {
                enter() {
                    generation++;
                    setOpen(false, false);
                    active = ['channel', 'bot'].includes(getTargetType());
                    enabled = false;
                    quota = null;
                    busy = false;
                    refreshing = false;
                    statusState = 'loading';
                    lastChecked = 0;
                    sourceMain = null;
                    draftInput.value = '';
                    clearResults();
                    styleInputs[0].checked = true;
                    note('');
                    root.classList.toggle('hidden', !active);
                    updateControls();
                    if (active) refreshStatus(generation);
                },
                leave() {
                    generation++;
                    setOpen(false, false);
                    active = false;
                    busy = false;
                    refreshing = false;
                    clearResults();
                    root.classList.add('hidden');
                    updateControls();
                },
            };
        },
    };
})();
