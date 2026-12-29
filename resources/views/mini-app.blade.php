
@php
    $minimumToman = \App\Models\PaymentSetting::minimumAmount();
    $minimumLabel = \App\Models\PaymentSetting::displayAmount($minimumToman);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>پنل تبلیغات</title>
    <style>
        @include('partials.ad-text-optimizer-styles')
    </style>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@100..900&display=swap');

        :root {
            color-scheme: dark;
            --bg: #101318;
            --surface: #191e27;
            --surface2: #222a36;
            --border: #2a3442;
            --text: #f2f4f8;
            --muted: #8995a7;
            --primary: #3998ed;
            --green: #25c58b;
            --red: #ff6575;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 0 0 100px;
            background: var(--bg);
            color: var(--text);
            font-family: 'Vazirmatn', Tahoma, sans-serif;
            font-size: 14px;
        }

        button, input { font-family: inherit; }

        button {
            cursor: pointer;
            border: none;
        }

        .container {
            width: 100%;
            max-width: 600px;
            margin: auto;
            padding: 20px 17px;
        }

/* هدر اصلی */
.header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    direction: rtl;
    margin-bottom: 25px;
}

/* برند */
.brand {
    display: flex;
    align-items: center;
    min-width: 0;
}

.brand h1 {
    font-size: 19px;
    font-weight: 900;
    margin: 0;
    color: #fff;
}

.brand p {
    color: var(--muted);
    font-size: 11px;
    margin: 4px 0 0;
}

/* لینک‌های پشتیبانی و کانال */
.header-links {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
    direction: rtl;
}

.header-link {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 8px 10px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    border: 1px solid rgba(255,255,255,0.08);
    transition: all .2s ease;
}

.header-link svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
}

.support-link {
    color: #48b9ff;
    background: rgba(40,160,230,0.10);
    border-color: rgba(40,160,230,0.2);
}

.channel-link {
    color: #a78bfa;
    background: rgba(139,92,246,0.10);
    border-color: rgba(139,92,246,0.2);
}

.header-link:active {
    transform: scale(.95);
    filter: brightness(1.2);
}

/* بخش خوشامدگویی */
.welcome {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    direction: rtl;
    margin-bottom: 24px;
    min-height: 55px;
}

.welcome-info {
    min-width: 0;
}

.welcome h2 {
    font-size: 19px;
    font-weight: 800;
    margin: 0 0 5px;
    color: #fff;
}

.welcome p {
    color: var(--muted);
    font-size: 12px;
    margin: 0;
    line-height: 1.8;
}
@media (max-width: 420px) {
    .welcome {
        gap: 6px;
    }

    .welcome h2 {
        font-size: 17px;
    }

    .welcome p {
        font-size: 10px;
    }

    .telegram-links {
        gap: 6px;
    }

    .telegram-link {
        padding: 9px;
        gap: 5px;
        font-size: 10px;
    }

    .telegram-link svg {
        width: 17px;
        height: 17px;
    }
}

/* Wallet */
.wallet {
    padding: 17px;
    margin-bottom: 22px;
    border-radius: 18px;
    background: var(--surface);
    border: 1px solid rgba(255,255,255,.07);
    direction: rtl;
}

.wallet-user {
    font-size: 13px;
    font-weight: 800;
    color: #fff;
    margin-bottom: 16px;
}

.wallet-balance-box {
    padding: 15px;
    border-radius: 14px;
    background: linear-gradient(135deg, #202b45, #191d32);
    border: 1px solid rgba(139,92,246,.2);
}

.wallet-balance-info {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.wallet-label {
    color: #c4c9d6;
    font-size: 11px;
}

.wallet-unit {
    color: #a5b4fc;
    font-size: 11px;
}

.wallet-amount {
    margin-top: 7px;
    color: #fff;
    font-size: 27px;
    font-weight: 900;
    letter-spacing: -.5px;
    direction: ltr;
    text-align: right;
    overflow-wrap: anywhere;
}

.reserved {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 14px;
    padding-top: 11px;
    border-top: 1px solid rgba(255,255,255,.09);
    color: #aeb6c8;
    font-size: 11px;
}

.reserved strong {
    color: #e5e7eb;
    font-weight: 700;
}

.wallet-actions {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 9px;
    margin-top: 12px;
}

.wallet-actions button {
    min-height: 43px;
    border-radius: 11px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.deposit-btn {
    border: 0;
    color: #fff;
    background: linear-gradient(135deg, #6559dc, #8055db);
}

.transactions-btn {
    color: #d7d9e3;
    background: rgba(255,255,255,.045);
    border: 1px solid rgba(255,255,255,.09);
}

.wallet-pricing {
    margin-top: 17px;
    padding-top: 14px;
    border-top: 1px solid rgba(255,255,255,.08);
}

.pricing-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
    color: #fff;
    font-size: 12px;
    font-weight: 800;
}

.pricing-badge {
    padding: 4px 8px;
    border-radius: 20px;
    color: #a5b4fc;
    background: rgba(139,92,246,.12);
    font-size: 9px;
    font-weight: 600;
}

.pricing-options {
    display: grid;
    grid-template-columns: 1fr 1px 1fr;
    align-items: center;
    gap: 10px;
}

.pricing-option {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.pricing-type {
    color: #aeb6c8;
    font-size: 10px;
}

.pricing-option strong {
    color: #fff;
    font-size: 13px;
}

.pricing-price {
    color: #fbbf24;
    font-size: 10px;
    font-weight: 800;
}

.pricing-divider {
    height: 48px;
    background: rgba(255,255,255,.1);
}

        .deposit-btn {
            border-radius: 11px;
            padding: 10px 15px;
            color: #14569a;
            background: white;
            font-weight: 800;
            font-size: 12px;
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 25px 0 13px;
        }

        .section-title h3 {
            font-size: 15px;
            margin: 0;
        }

        .section-title span {
            color: var(--muted);
            font-size: 11px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2,1fr);
            gap: 11px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 16px;
        }

        .stat-icon {
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: var(--surface2);
            margin-bottom: 12px;
        }

        .stat-value {
            font-size: 22px;
            font-weight: 800;
        }

        .stat-label {
            color: var(--muted);
            font-size: 11px;
            margin-top: 3px;
        }

        .empty {
            background: var(--surface);
            border: 1px dashed var(--border);
            border-radius: 15px;
            padding: 28px 15px;
            text-align: center;
            color: var(--muted);
        }

        .empty strong {
            display: block;
            color: var(--text);
            margin-bottom: 5px;
        }

        .create-btn, .primary-btn {
            width: 100%;
            border-radius: 14px;
            background: var(--primary);
            color: white;
            padding: 14px;
            font-size: 14px;
            font-weight: 800;
            margin-top: 15px;
        }

      .bottom-nav {
    position: fixed;
    bottom: 0;
    right: 0;
    left: 0;
    z-index: 10;
    height: 72px;
    box-sizing: border-box;
    background: rgba(25,30,39,.97);
    border-top: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-around;
    padding: 8px 5px 12px;
}
        .nav-item {
            color: var(--muted);
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            font-size: 10px;
        }

        .nav-item.active { color: var(--primary); }
        .nav-icon {
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nav-icon svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
        .hidden { display: none !important; }

        #status {
            color: var(--muted);
            text-align: center;
            padding: 35px 10px;
        }

        #status.error { color: var(--red); }

        .panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 20px;
            margin-top: 18px;
        }

        .back-btn {
            color: var(--muted);
            background: transparent;
            font-size: 13px;
            padding: 0;
            margin-bottom: 20px;
        }

        .panel h2 {
            font-size: 18px;
            margin: 0 0 7px;
        }

        .description {
            color: var(--muted);
            font-size: 12px;
            line-height: 2;
            margin-bottom: 20px;
        }

        .input-label {
            display: block;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .amount-input {
            width: 100%;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 12px;
            color: white;
            padding: 15px;
            font-size: 17px;
            outline: none;
            direction: ltr;
            text-align: right;
        }

        .amount-input:focus {
            border-color: var(--primary);
        }

        .hint {
            color: var(--muted);
            font-size: 11px;
            margin-top: 9px;
        }

        .error-message {
            color: var(--red);
            font-size: 12px;
            margin-top: 10px;
            min-height: 18px;
        }

        .card-number {
            direction: ltr;
            text-align: center;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 1px;
            background: var(--surface2);
            padding: 15px 8px;
            border-radius: 12px;
            margin: 12px 0;
            overflow-wrap: anywhere;
        }

        .holder {
            text-align: center;
            color: var(--muted);
            font-size: 12px;
        }

        .payment-amount {
            text-align: center;
            font-size: 22px;
            font-weight: 800;
            margin: 20px 0;
        }

        .copy-btn {
            width: 100%;
            padding: 12px;
            border-radius: 11px;
            background: var(--surface2);
            color: white;
            font-size: 12px;
        }

        .tracking {
            padding: 12px;
            border-radius: 10px;
            background: rgba(37,197,139,.1);
            color: var(--green);
            font-size: 12px;
            text-align: center;
            margin-top: 15px;
            overflow-wrap: anywhere;
        }

        .notice {
            color: var(--muted);
            font-size: 11px;
            line-height: 2;
            margin-top: 15px;
        }

        .loading { opacity: .6; pointer-events: none; }
        .wallet-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
        .transactions-btn {
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: rgba(255, 255, 255, 0.08);
    color: inherit;
    padding: 11px 14px;
    border-radius: 12px;
    font-family: inherit;
    font-size: 13px;
    cursor: pointer;
}

.transactions-btn:active {
    transform: scale(0.97);
}

@media (max-width: 480px) {
    .wallet-actions {
        width: 100%;
    }

    .wallet-actions button {
        flex: 1;
        white-space: nowrap;
    }
}
.campaign-type-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 20px;
}

.campaign-type-card {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    border: 1px solid rgba(255, 255, 255, 0.10);
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.05);
    color: inherit;
    font-family: inherit;
    text-align: right;
    cursor: pointer;
    transition: 0.2s ease;
}

.campaign-type-card:hover {
    background: rgba(255, 255, 255, 0.08);
    transform: translateY(-1px);
}

.campaign-type-card:active {
    transform: scale(0.98);
}

.campaign-type-icon {
    width: 46px;
    height: 46px;
    min-width: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: rgba(255, 255, 255, 0.08);
    font-size: 22px;
}

.campaign-type-content {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.campaign-type-content strong {
    font-size: 14px;
}

.campaign-type-content span {
    font-size: 11px;
    line-height: 1.8;
    opacity: 0.65;
}

.campaign-type-arrow {
    font-size: 18px;
    opacity: 0.5;
}
.target-input-row {
    display: flex;
    align-items: center;
    gap: 8px;
}

.target-input-row .amount-input {
    flex: 1;
    min-width: 0;
    direction: ltr;
    text-align: left;
}

.target-add-btn {
    border: 0;
    border-radius: 12px;
    padding: 12px 18px;
    background: #2563eb;
    color: #fff;
    font-family: inherit;
    font-size: 13px;
    cursor: pointer;
    white-space: nowrap;
}

.target-selected-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 24px;
    margin-bottom: 12px;
    font-size: 13px;
}

.target-selected-header span {
    opacity: 0.65;
    font-size: 12px;
}

.selected-target-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.target-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px;
    border: 1px solid rgba(255,255,255,0.10);
    border-radius: 12px;
    background: rgba(255,255,255,0.04);
}

.target-item-name {
    direction: ltr;
    text-align: left;
    font-size: 13px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.target-remove-btn {
    border: 0;
    border-radius: 8px;
    padding: 7px 10px;
    background: rgba(239,68,68,0.12);
    color: #ef4444;
    font-family: inherit;
    cursor: pointer;
    font-size: 12px;
}

.divider-space {
    height: 1px;
    background: rgba(255,255,255,0.10);
    margin: 24px 0;
}

.target-summary {
    margin-top: 20px;
    padding: 13px;
    border-radius: 12px;
    background: rgba(255,255,255,0.05);
    font-size: 13px;
    text-align: center;
}
.ad-textarea {
    width: 100%;
    min-height: 150px;
    resize: vertical;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: var(--surface);
    color: var(--text);
    padding: 14px;
    font-family: inherit;
    font-size: 15px;
    line-height: 1.9;
    outline: none;
}

.ad-textarea:focus {
    border-color: var(--primary);
}

#adTextCounter {
    font-size: 13px;
    color: var(--muted);
}
#adImageInput {
    padding: 12px;
    font-size: 13px;
}

#adImagePreviewBox {
    margin-top: 12px;
}

#adImagePreviewBox img {
    display: block;
    background: var(--surface);
}

.preview-box {
    width: 100%;
    padding: 14px;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: var(--surface);
    color: var(--text);
    font-size: 15px;
    line-height: 1.9;
    word-break: break-word;
    margin-bottom: 18px;
}

.preview-image-box {
    width: 100%;
    padding: 10px;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: var(--surface);
    margin-bottom: 18px;
}

.preview-image-box img {
    display: block;
    width: 100%;
    max-height: 260px;
    object-fit: contain;
    border-radius: 10px;
}
.preview-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 20px;
}

.secondary-btn {
    width: 100%;
    padding: 14px;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: var(--surface);
    color: var(--text);
    font-family: inherit;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}
/* کارت‌های تبلیغات */
.campaign-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.campaign-card {
    position: relative;
    padding: 18px;
    border: 1px solid var(--border);
    border-radius: 16px;
    background: var(--surface);
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
    transition: border-color 0.2s, transform 0.2s;
}

.campaign-card h3 {
    margin: 0 0 12px;
    color: var(--text);
    font-size: 16px;
    font-weight: 700;
}

.campaign-card p {
    margin: 12px 0;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

.campaign-status {
    display: inline-flex;
    align-items: center;
    padding: 5px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.campaign-status.status-draft {
    background: #e5e7eb;
    color: #374151;
}

.campaign-status.status-pending {
    background: #ffedd5;
    color: #c2410c;
}

.campaign-status.status-approved {
    background: #dbeafe;
    color: #1d4ed8;
}

.campaign-status.status-active {
    background: #dcfce7;
    color: #15803d;
}

.campaign-status.status-completed {
    background: #f3e8ff;
    color: #7e22ce;
}

.campaign-status.status-rejected {
    background: #fee2e2;
    color: #b91c1c;
}

.campaign-details {
    padding-top: 12px;
    margin-top: 12px;
    border-top: 1px solid var(--border);
    color: var(--muted);
    font-size: 13px;
}

.campaign-card.draft-editable {
    cursor: pointer;
    border-color: var(--primary);
}

.campaign-card.draft-editable:active {
    transform: scale(0.99);
}
/* Campaign Performance Report */
.campaign-report {
    margin-top: 16px;
    padding: 14px;
    border-radius: 14px;
    background: rgba(128, 128, 128, 0.08);
    border: 1px solid rgba(128, 128, 128, 0.15);
}

.campaign-report-title {
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 12px;
    color: var(--text-color, inherit);
}

.campaign-report-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.report-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 11px;
    border-radius: 10px;
    background: rgba(128, 128, 128, 0.07);
}

.report-item span {
    font-size: 11px;
    opacity: 0.7;
}

.report-item strong {
    font-size: 17px;
    font-weight: 800;
    direction: rtl;
    overflow-wrap: anywhere;
}
.recent-campaign-container {
    margin-top: 15px;
}
/* Live Telegram Ad Button */
.live-ad-button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    box-sizing: border-box;
    margin-top: 12px;
    padding: 12px 16px;
    border-radius: 12px;
    background: rgba(34, 211, 238, 0.12);
    border: 1px solid rgba(34, 211, 238, 0.35);
    color: #22d3ee;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background 0.2s ease;
}

.live-ad-button:active {
    background: rgba(34, 211, 238, 0.22);
}
/* ===============================
   Channel Bank Modal
================================ */

.channel-bank-modal {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    background: rgba(0, 0, 0, 0.72);
    backdrop-filter: blur(5px);
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.25s ease, visibility 0.25s ease;
}

.channel-bank-modal.active {
    opacity: 1;
    visibility: visible;
}

.channel-bank-panel {
    width: 100%;
    max-width: 600px;
    height: 92%;
    display: flex;
    flex-direction: column;
    background: #151923;
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 24px 24px 0 0;
    overflow: hidden;
    transform: translateY(35px);
    transition: transform 0.25s ease;
}

.channel-bank-modal.active .channel-bank-panel {
    transform: translateY(0);
}

.channel-bank-header {
    padding: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}

.channel-bank-close {
    width: 38px;
    height: 38px;
    border: 0;
    border-radius: 12px;
    background: #252b38;
    color: #fff;
    font-size: 22px;
    cursor: pointer;
}

.channel-bank-search {
    padding: 14px 18px;
}

.channel-bank-search input {
    width: 100%;
    box-sizing: border-box;
    padding: 13px 15px;
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 13px;
    background: #202633;
    color: #fff;
    outline: none;
    font-family: inherit;
}

.channel-bank-categories {
    display: flex;
    gap: 8px;
    padding: 0 18px 14px;
    overflow-x: auto;
    flex-shrink: 0;
}

.channel-bank-category {
    flex-shrink: 0;
    padding: 9px 15px;
    border: 1px solid rgba(255,255,255,0.09);
    border-radius: 12px;
    background: #202633;
    color: #cbd0dc;
    font-family: inherit;
    cursor: pointer;
}

.channel-bank-category.active {
    background: rgba(64, 130, 255, 0.18);
    border-color: #4082ff;
    color: #75a8ff;
}

.channel-bank-list {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    padding: 4px 18px 18px;
}

.channel-bank-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px;
    margin-bottom: 9px;
    background: #202633;
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 15px;
}

.channel-bank-item-info {
    min-width: 0;
    flex: 1;
}

.channel-bank-item-title {
    display: block;
    color: #fff;
    font-size: 14px;
    font-weight: 700;
}

.channel-bank-item-username {
    display: block;
    direction: ltr;
    text-align: right;
    color: #9da8ba;
    font-size: 12px;
    margin-top: 5px;
}

.channel-bank-item-members {
    display: block;
    color: #7f8ba0;
    font-size: 11px;
    margin-top: 5px;
}

.channel-bank-add {
    flex-shrink: 0;
    padding: 9px 13px;
    border: 0;
    border-radius: 10px;
    background: #3478f6;
    color: #fff;
    font-family: inherit;
    font-size: 12px;
    cursor: pointer;
}

.channel-bank-add:disabled {
    background: #263b32;
    color: #72d6a0;
    cursor: default;
}

.channel-bank-footer {
    padding: 14px 18px calc(14px + env(safe-area-inset-bottom));
    border-top: 1px solid rgba(255,255,255,0.08);
    background: #151923;
}

.channel-bank-done {
    width: 100%;
    padding: 14px;
    border: 0;
    border-radius: 13px;
    background: #3478f6;
    color: #fff;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}

.channel-bank-empty {
    padding: 35px 15px;
    text-align: center;
    color: #8d98aa;
    font-size: 13px;
}

@media (min-width: 600px) {
    .channel-bank-modal {
        align-items: center;
        padding: 20px;
    }

    .channel-bank-panel {
        height: min(85vh, 750px);
        border-radius: 24px;
    }
}
.telegram-links {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    margin-top: 18px;
}

.telegram-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;

    padding: 9px 14px;

    border-radius: 12px;

    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.08);

    color: #ffffff;
    text-decoration: none;

    font-size: 13px;
    font-weight: 600;

    transition:
        transform 0.15s ease,
        background 0.15s ease,
        border-color 0.15s ease;
}

.telegram-link:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.15);
}

.telegram-link:active {
    transform: scale(0.96);
}

.telegram-link svg {
    width: 20px;
    height: 20px;
    fill: currentColor;
    flex-shrink: 0;
}
/* Stories */
.stories-section {
    margin: 18px 0 24px;
    direction: rtl;
}

.stories-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
}

.stories-header h3 {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
}

.stories-header span {
    font-size: 11px;
    color: #999;
}

.stories-list {
    display: flex;
    gap: 14px;
    overflow-x: auto;
    padding: 4px 2px 10px;
    scrollbar-width: none;
}

.stories-list::-webkit-scrollbar {
    display: none;
}

.story-item {
    flex: 0 0 68px;
    width: 68px;
    text-align: center;
    cursor: pointer;
}

.story-avatar {
    width: 66px;
    height: 66px;
    padding: 3px;
    border-radius: 50%;
    background: linear-gradient(135deg, #8b5cf6, #ec4899, #f59e0b);
}

.story-avatar img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
    border-radius: 50%;
    border: 2px solid #111827;
}

.story-title {
    display: block;
    margin-top: 7px;
    font-size: 11px;
    color: #e5e7eb;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
/* Story Viewer */
.story-viewer {
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: #080808;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.story-viewer.hidden {
    display: none;
}

.story-viewer-progress {
    position: absolute;
    top: 12px;
    left: 12px;
    right: 12px;
    height: 3px;
    display: flex;
    gap: 4px;
    z-index: 3;
}

.story-progress-segment {
    flex: 1;
    height: 3px;
    background: rgba(255,255,255,.35);
    border-radius: 10px;
    overflow: hidden;
}

.story-progress-fill {
    height: 100%;
    width: 0;
    background: #fff;
}

.story-close {
    position: absolute;
    top: 28px;
    left: 14px;
    z-index: 5;
    width: 38px;
    height: 38px;
    border: 0;
    border-radius: 50%;
    background: rgba(0,0,0,.45);
    color: #fff;
    font-size: 28px;
    cursor: pointer;
}

.story-viewer-content {
    position: relative;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.story-viewer-content img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.story-viewer-title,
.story-viewer-description {
    position: absolute;
    right: 20px;
    left: 20px;
    color: #fff;
    text-align: right;
    text-shadow: 0 1px 5px #000;
    z-index: 2;
}

.story-viewer-title {
    bottom: 75px;
    font-size: 18px;
    font-weight: 700;
}

.story-viewer-description {
    bottom: 38px;
    font-size: 13px;
}

.story-navigation {
    position: absolute;
    inset: 0;
    display: flex;
    z-index: 2;
}

.story-navigation button {
    flex: 1;
    border: 0;
    background: transparent;
    cursor: pointer;
}


.bottom-nav {
    position: fixed;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    justify-items: center;
    align-items: center;
    direction: rtl;
}

.nav-item {
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    min-width: 0;
    text-decoration: none;
    color: var(--muted);
    font-size: 10px;
}

.nav-item.active {
    color: var(--primary);
}

/* دکمه ساخت تبلیغ */
.create-ad-nav {
    position: relative;
    left: auto;
    top: auto;
    transform: none;
    width: 100%;
    flex: none;
    color: #22d3ee !important;
    font-weight: 800;
    gap: 3px;
    grid-column: 2 / 4;
    grid-row: 1;
}

.create-ad-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    background: linear-gradient(135deg, #06b6d4, #0284c7);
    border: 3px solid #191e27;
    box-shadow: 0 4px 15px rgba(6,182,212,.3);
}

.create-ad-icon svg {
    width: 23px;
    height: 23px;
    fill: none;
    stroke: #fff;
    stroke-width: 2.3;
    stroke-linecap: round;
}


    </style>
</head>

<body>

<div class="container">

<header class="header">

    <div class="brand">
        <div>
            <h1>ادز با ما</h1>
            <p>پنل هوشمند تلگرام ادز</p>
        </div>
    </div>

    <div class="header-links">

        <a href="https://t.me/payavpn_sp"
           target="_blank"
           rel="noopener noreferrer"
           class="header-link support-link">
            <svg viewBox="0 0 24 24" fill="none">
                <path d="M4 13V11C4 6.58 7.58 3 12 3C16.42 3 20 6.58 20 11V13"
                      stroke="currentColor" stroke-width="1.8"
                      stroke-linecap="round"/>
                <rect x="3" y="11" width="4" height="7"
                      rx="2" stroke="currentColor" stroke-width="1.8"/>
                <rect x="17" y="11" width="4" height="7"
                      rx="2" stroke="currentColor" stroke-width="1.8"/>
                <path d="M20 18C20 20 18 21 15 21H13"
                      stroke="currentColor" stroke-width="1.8"
                      stroke-linecap="round"/>
            </svg>
            <span>پشتیبانی</span>
        </a>

        <a href="https://t.me/adsbama_com"
           target="_blank"
           rel="noopener noreferrer"
           class="header-link channel-link">
            <svg viewBox="0 0 24 24" fill="none">
                <path d="M3 10V14H7L17 19V5L7 10H3Z"
                      stroke="currentColor" stroke-width="1.8"
                      stroke-linejoin="round"/>
                <path d="M7 14L9 20H13L11 16"
                      stroke="currentColor" stroke-width="1.8"
                      stroke-linejoin="round"/>
                <path d="M20 9C21.5 10.5 21.5 13.5 20 15"
                      stroke="currentColor" stroke-width="1.8"
                      stroke-linecap="round"/>
            </svg>
            <span>کانال</span>
        </a>

    </div>

</header>

<div id="status">در حال ورود به ادز با ما...</div>

<main id="dashboard" class="hidden">

    <!-- Stories -->
<section class="stories-section" id="storiesSection" style="display:none;">
    <div class="stories-header">
        <h3>نمونه تبلیغات</h3>
        <span>تجربه‌های واقعی</span>
    </div>

    <div class="stories-list" id="storiesList"></div>
</section>


<section class="wallet" id="wallet">

    <!-- نام کاربر -->
    <div class="wallet-user" id="welcomeName">سلام</div>

    <!-- موجودی -->
    <div class="wallet-balance-box">
        <div class="wallet-balance-info">
            <span class="wallet-label">موجودی کیف پول</span>
            <span class="wallet-unit">تومان</span>
        </div>

        <div class="wallet-amount" id="walletBalance">۰</div>

    </div>

    <!-- عملیات کیف پول -->
    <div class="wallet-actions">
        <button class="deposit-btn" id="depositButton">
            + افزایش موجودی
        </button>

        <button class="transactions-btn" id="transactionsButton">
            تاریخچه تراکنش‌ها
        </button>
    </div>

    <!-- تعرفه‌ها -->
    <div class="wallet-pricing">
        <div class="pricing-header">
            <span>تعرفه تبلیغات</span>
            <span class="pricing-badge">تعرفه ثابت</span>
        </div>

        <div class="pricing-options">
            <div class="pricing-option">
                <span class="pricing-type">تبلیغات بنری</span>
                <strong>۵,۰۰۰ بازدید</strong>
                <span class="pricing-price"><span data-min-price>{{ $minimumLabel }}</span> تومان</span>
            </div>

            <div class="pricing-divider"></div>

            <div class="pricing-option">
                <span class="pricing-type">تبلیغات متنی</span>
                <strong>۱۰,۰۰۰ بازدید</strong>
                <span class="pricing-price"><span data-min-price>{{ $minimumLabel }}</span> تومان</span>
            </div>
        </div>
    </div>

</section>



<div class="section-title">
    <h3>وضعیت تبلیغات</h3>
    <span>آمار حساب شما</span>
</div>


<section class="stats">

    <div class="stat-card"
         id="totalCampaignsCard"
         onclick="showCampaignList('all')"
         style="cursor:pointer;">

        <div class="stat-icon">📢</div>

        <div class="stat-value" id="totalCampaignsCount">۰</div>

        <div class="stat-label">کل تبلیغات</div>
    </div>

    <div class="stat-card"
         id="activeCampaignsCard"
         onclick="showCampaignList('active')"
         style="cursor:pointer;">

        <div class="stat-icon">🚀</div>

        <div class="stat-value" id="activeCampaignsCount">۰</div>

        <div class="stat-label">تبلیغات فعال</div>
    </div>

</section>
<div id="recentCampaignContainer" class="recent-campaign-container">
    <div class="empty">
        <strong>هنوز تبلیغی ثبت نکرده‌اید</strong>
        تبلیغات شما در این قسمت نمایش داده می‌شوند.
    </div>
</div>

        <button class="create-btn" id="createCampaignButton">
            + ساخت تبلیغ جدید
        </button>

    </main>
    
<section id="createCampaignPage" class="hidden">

    <button class="back-btn" id="campaignBackButton">
        → بازگشت به پنل
    </button>

    <div class="panel">

        <h2>ساخت تبلیغ جدید</h2>

        <p class="description">
            ابتدا برای کمپین خود یک نام انتخاب کنید، سپس روش هدف‌گذاری را مشخص کنید.
        </p>

        <label class="input-label" for="campaignTitleInput">
            نام کمپین
        </label>

        <input
            type="text"
            id="campaignTitleInput"
            class="amount-input"
            placeholder="مثلاً تبلیغات فروشگاه پاییزه"
            maxlength="100"
            autocomplete="off"
        >

        <div class="hint">
            این نام برای شناسایی و مدیریت کمپین شما استفاده می‌شود.
        </div>

        <div id="campaignTitleError" class="error-message"></div>

        <div class="section-title" style="margin-top: 25px;">
            <h3>انتخاب روش هدف‌گذاری</h3>
        </div>
        <div class="campaign-type-list">

    <button
        type="button"
        class="campaign-type-card"
        data-campaign-type="channel"
    >
        <div class="campaign-type-icon">📢</div>

        <div class="campaign-type-content">
            <strong>کانال تلگرام</strong>
            <span>
                تبلیغ خود را برای کانال‌های تلگرامی هدف‌گذاری کنید.
            </span>
        </div>

        <div class="campaign-type-arrow">←</div>
    </button>

    <button
        type="button"
        class="campaign-type-card"
        data-campaign-type="bot"
    >
        <div class="campaign-type-icon">🤖</div>

        <div class="campaign-type-content">
            <strong>ربات تلگرام</strong>
            <span>
                تبلیغ خود را برای کاربران ربات‌های تلگرامی هدف‌گذاری کنید.
            </span>
        </div>

        <div class="campaign-type-arrow">←</div>
    </button>

    <button
        type="button"
        class="campaign-type-card"
        data-campaign-type="users"
    >
        <div class="campaign-type-icon">👥</div>

        <div class="campaign-type-content">
            <strong>
                تبلیغات کاربران
                <small style="color:#63e4ff">جدید</small>
            </strong>
            <span>
                مخاطبان کانال‌ها را براساس کشور، زبان و دستگاه انتخاب کنید.
            </span>
        </div>

        <div class="campaign-type-arrow">←</div>
    </button>

    <button
        type="button"
        class="campaign-type-card"
        data-campaign-type="search"
    >
        <div class="campaign-type-icon">🔎</div>

        <div class="campaign-type-content">
            <strong>جستجوی تلگرام</strong>
            <span>
                تبلیغ خود را بر اساس کلمات و عبارت‌های جستجو هدف‌گذاری کنید.
            </span>
        </div>

        <div class="campaign-type-arrow">←</div>
    </button>

</div>

</div>
</section>

<section id="searchKeywordsPage" class="hidden">

    <button class="back-btn" id="searchKeywordsBackButton">
        → بازگشت به انتخاب نوع تبلیغ
    </button>

    <div class="panel">

        <h2>عبارت‌های جستجوی تلگرام</h2>

        <p class="description">
            کلمات و عبارت‌هایی را وارد کنید که می‌خواهید تبلیغ شما هنگام جستجوی آن‌ها نمایش داده شود.
        </p>

        <label class="input-label" for="searchKeywordInput">
            عبارت جستجو
        </label>

        <div class="target-input-row">

            <input
                type="text"
                id="searchKeywordInput"
                class="amount-input"
                placeholder="مثلاً خرید لباس"
                maxlength="255"
                autocomplete="off"
            >

            <button
                type="button"
                class="target-add-btn"
                id="addSearchKeywordButton"
            >
                افزودن
            </button>

        </div>

        <div class="hint">
            حداکثر ۱۰ کلمه یا عبارت جستجو می‌توانید اضافه کنید.
        </div>

        <div id="searchKeywordError" class="error-message"></div>

        <div class="target-selected-header">
            <strong>عبارت‌های انتخاب‌شده</strong>
            <span id="searchKeywordsCount">۰ از ۱۰</span>
        </div>

        <div
            id="selectedSearchKeywordsList"
            class="selected-target-list"
        >
            <div class="hint" id="noSearchKeywords">
                هنوز عبارتی اضافه نکرده‌اید.
            </div>
        </div>

        <div class="divider-space"></div>

        <button
            type="button"
            class="primary-btn"
            id="continueSearchKeywordsButton"
        >
            ادامه
        </button>

        <div
            id="continueSearchKeywordsError"
            class="error-message"
        ></div>

    </div>

</section>
<section id="searchDestinationPage" class="hidden">

    <button class="back-btn" id="searchDestinationBackButton">
        → بازگشت به عبارت‌های جستجو
    </button>

    <div class="panel">

        <h2>مقصد تبلیغ</h2>

        <p class="description">
            کانال یا رباتی را انتخاب کنید که می‌خواهید تبلیغ آن در نتایج جستجو نمایش داده شود.
        </p>

        <label class="input-label">
            نوع مقصد
        </label>

        <div class="campaign-type-grid">

            <button
                type="button"
                class="campaign-type-card"
                data-search-destination-type="channel"
            >
                <div class="campaign-type-icon">📢</div>

                <div class="campaign-type-content">
                    <strong>کانال تلگرام</strong>
                    <span>
                        تبلیغ کانال شما نمایش داده می‌شود.
                    </span>
                </div>

                <div class="campaign-type-arrow">←</div>
            </button>

            <button
                type="button"
                class="campaign-type-card"
                data-search-destination-type="bot"
            >
                <div class="campaign-type-icon">🤖</div>

                <div class="campaign-type-content">
                    <strong>ربات تلگرام</strong>
                    <span>
                        تبلیغ ربات شما نمایش داده می‌شود.
                    </span>
                </div>

                <div class="campaign-type-arrow">←</div>
            </button>

        </div>

        <label
            class="input-label"
            for="searchDestinationInput"
            style="margin-top:16px;"
        >
            آیدی کانال یا ربات
        </label>

        <input
            type="text"
            id="searchDestinationInput"
            class="amount-input"
            placeholder="@channelname"
            dir="ltr"
            autocomplete="off"
        >

        <div class="hint">
            آیدی عمومی کانال یا ربات را با @ یا لینک عمومی تلگرام وارد کنید.
        </div>

        <div
            id="searchDestinationError"
            class="error-message"
        ></div>

        <button
            type="button"
            class="primary-btn"
            id="continueSearchDestinationButton"
        >
            ادامه و پیش‌نمایش
        </button>

    </div>

</section>

    <section id="channelTargetPage" class="hidden">
    <button class="back-btn" id="channelBackButton">
        → بازگشت به انتخاب نوع تبلیغ
    </button>

    <div class="panel">

        @include('partials.user-audience')
        <div id="channelOnlyHeader">
        <h2>هدف‌گذاری کانال‌های تلگرام</h2>

        <p class="description">
            کانال‌هایی را که می‌خواهید تبلیغ شما در آن‌ها هدف‌گذاری شود انتخاب کنید.
        </p></div>

        <div class="section-title">
            <h3>کانال‌های دلخواه من</h3>
            <span>افزودن دستی</span>
        </div>

        <label class="input-label" for="channelUsernameInput">
            آیدی کانال تلگرام
        </label>

        <div class="target-input-row">
            <input
                type="text"
                id="channelUsernameInput"
                class="amount-input"
                placeholder="@channelname"
                dir="ltr"
                autocomplete="off"
            >

            <button
                type="button"
                class="target-add-btn"
                id="addChannelButton"
            >
                افزودن
            </button>
        </div>

        <div class="hint">
            آیدی کانال باید عمومی و با @ یا بدون آن وارد شود.
        </div>

        <div id="channelInputError" class="error-message"></div>

        <div class="target-selected-header">
            <strong>کانال‌های انتخاب‌شده</strong>
            <span id="selectedChannelsCount">۰ کانال</span>
        </div>

        <div id="selectedChannelsList" class="selected-target-list">

            <div class="hint" id="noSelectedChannels">
                هنوز کانالی اضافه نکرده‌اید.
            </div>

        </div>

        <div class="divider-space"></div>

        <div class="section-title" id="bankHeading">
    <h3>کانال‌های پیشنهادی ما</h3>
</div>

<button
    type="button"
    class="primary-btn"
    id="openChannelBankButton"
    style="margin-top: 12px;"
>
    📚 انتخاب کانال از بانک ما
</button>

        <div class="target-summary" id="channelTargetSummary">
            تعداد کانال‌های انتخاب‌شده: ۰
        </div>

        <button
            type="button"
            class="primary-btn"
            id="continueChannelButton"
        >
            ادامه
        </button>

        <div id="continueChannelError" class="error-message"></div>

    </div>

</section>
<!-- Bot Target Page -->
<section id="botTargetPage" class="hidden">

    <button class="back-btn" id="botBackButton">
        → بازگشت به انتخاب نوع تبلیغ
    </button>

    <div class="panel">

        <h2>هدف‌گذاری ربات‌های تلگرام</h2>

        <p class="description">
            ربات‌هایی را که می‌خواهید تبلیغ شما در آن‌ها هدف‌گذاری شود انتخاب کنید.
        </p>

        <div class="section-title">
            <h3>ربات‌های دلخواه من</h3>
            <span>افزودن دستی</span>
        </div>

        <label class="input-label" for="botUsernameInput">
            آیدی ربات تلگرام
        </label>

        <div class="target-input-row">

            <input
                type="text"
                id="botUsernameInput"
                class="amount-input"
                placeholder="@botname"
                dir="ltr"
                autocomplete="off"
            >

            <button
                type="button"
                class="target-add-btn"
                id="addBotButton"
            >
                افزودن
            </button>

        </div>

        <div class="hint">
            آیدی ربات باید عمومی و با @ یا بدون آن وارد شود.
        </div>

        <div id="botInputError" class="error-message"></div>

        <div class="target-selected-header">

            <strong>ربات‌های انتخاب‌شده</strong>

            <span id="selectedBotsCount">
                ۰ ربات
            </span>

        </div>

        <div id="selectedBotsList" class="selected-target-list">

            <div class="hint" id="noSelectedBots">
                هنوز رباتی اضافه نکرده‌اید.
            </div>

        </div>

        <div class="target-summary" id="botTargetSummary">
            تعداد ربات‌های انتخاب‌شده: ۰
        </div>

        <button
            type="button"
            class="primary-btn"
            id="continueBotButton"
        >
            ادامه
        </button>

        <div id="continueBotError" class="error-message"></div>

    </div>

</section>
<!-- Channel Bank Modal -->
<div id="channelBankModal" class="channel-bank-modal" aria-hidden="true">

    <div
        class="channel-bank-panel"
        role="dialog"
        aria-modal="true"
        aria-labelledby="channelBankTitle"
    >

        <div class="channel-bank-header">
            <div>
                <strong id="channelBankTitle">انتخاب از بانک کانال‌ها</strong>
                <div
                    id="channelBankSelectedCount"
                    style="font-size:12px;color:#9da8ba;margin-top:6px;"
                >
                    ۰ کانال انتخاب شده
                </div>
            </div>

            <button
                type="button"
                class="channel-bank-close"
                id="channelBankClose"
            >×</button>
        </div>

        <div class="channel-bank-search">
            <input
                type="search"
                id="channelBankSearchInput"
                placeholder="جست‌وجوی نام یا آیدی کانال..."
                autocomplete="off"
            >
        </div>

        <div
            id="channelBankCategories"
            class="channel-bank-categories"
        ></div>

        <div
            id="channelBankList"
            class="channel-bank-list"
        >
            <div class="channel-bank-empty" id="channelBankEmpty">
                برای مشاهده کانال‌ها یک دسته‌بندی انتخاب کنید.
            </div>
        </div>

        <div class="channel-bank-footer">
            <button
                type="button"
                id="channelBankDone"
                class="channel-bank-done"
            >
                تأیید و بازگشت
            </button>
        </div>

    </div>
</div>
<!-- End Channel Bank Modal -->
</section>
<section id="adContentPage" class="hidden">
    <button class="back-btn" id="adContentBackButton">
        → بازگشت به هدف‌گذاری
    </button>

    <div class="panel ad-copy-panel">
        <div class="ad-copy-header">
            <h2>متن تبلیغ</h2>
            <p>متن خود را بنویسید یا با کمک هوش مصنوعی بهترش کنید.</p>
        </div>

        @include('partials.ad-text-optimizer')

        <div class="ad-copy-label">
            <label for="adTextInput">متن تبلیغ شما</label>
            <span id="adTextCounter" dir="ltr" aria-live="polite">۰ / ۱۶۰</span>
        </div>

        <textarea
            id="adTextInput"
            class="ad-textarea"
            maxlength="160"
            rows="4"
            placeholder="متن تبلیغ خود را اینجا بنویسید…"
        ></textarea>
        <div id="adTextError" class="error-message"></div>

        <div class="ad-copy-target">
            <span id="adSelectedTargetLabel">کانال‌های انتخاب‌شده</span>
            <strong id="adSelectedChannelsCount">۰</strong>
        </div>

        <div id="botDestinationSlot"></div>
        <button type="button" class="primary-btn" id="continueAdContentButton">
            ادامه به تصویر و لینک
        </button>
        <div id="continueAdContentError" class="error-message"></div>
    </div>
</section>

<section id="adDetailsPage" class="hidden">

    <button class="back-btn" id="adDetailsBackButton">
        → بازگشت به متن تبلیغ
    </button>

    <div class="panel">

        <h2>تصویر و لینک تبلیغ</h2>

        <p class="description">
            در صورت تمایل می‌توانید برای تبلیغ خود تصویر و لینک مقصد تعیین کنید.
        </p>

        <div class="section-title">
            <h3>تصویر تبلیغ</h3>
            <span>اختیاری</span>
        </div>

        <label class="input-label" for="adImageInput">
            انتخاب تصویر افقی
        </label>

        <input
            type="file"
            id="adImageInput"
            class="amount-input"
            accept="image/*"
        >

        <div class="hint" style="line-height: 1.8;">
    <div id="photoHint">تصویر افقی با نسبت ۱۶:۹ انتخاب کنید.</div>
    <div style="margin-top: 6px;">انتخاب تصویر اختیاری است.</div>
</div>

        <div id="adImagePreviewBox" class="hidden">
            <img
                id="adImagePreview"
                alt="پیش‌نمایش تصویر تبلیغ"
                style="width:100%; max-height:220px; object-fit:contain; border-radius:12px; margin-top:12px;"
            >

            <button
                type="button"
                class="target-remove-btn"
                id="removeAdImageButton"
            >
                حذف تصویر
            </button>
        </div>

        <div class="divider-space"></div>

        <div id="channelDestinationSlot">
        <div id="adDestinationFields">
        <div class="section-title">
            <h3>لینک مقصد</h3>
            <span>ضروری</span>
        </div>

        <label class="input-label" for="adDestinationInput">
            آدرس مقصد تبلیغ
        </label>

   <input
    type="text"
    id="adDestinationInput"
    class="amount-input"
    placeholder="@username یا https://t.me/username"
    dir="ltr"
>

<div class="hint">
    آیدی تلگرام (مثل @mychannel) یا لینک مقصد را وارد کنید.
</div>
        <!-- مقصد اختصاصی تبلیغات جستجو -->
        

        <div id="adDetailsError" class="error-message"></div>
        </div>
        </div>

        <button
            type="button"
            class="primary-btn"
            id="continueAdDetailsButton"
        >
            ادامه و پیش‌نمایش
        </button>

    </div>

</section>

<section id="adPreviewPage" class="hidden">

    <button class="back-btn" id="adPreviewBackButton">
        → بازگشت
    </button>

    <div class="panel">

        <h2>پیش‌نمایش تبلیغ</h2>

        <p class="description">
            اطلاعات تبلیغ خود را بررسی کنید و در صورت تأیید، آن را ذخیره یا برای انتشار ارسال کنید.
        </p>

        <!-- متن تبلیغ: فقط Channel و Bot -->
        <div id="previewTextSection">

            <div class="section-title">
                <h3>متن تبلیغ</h3>
            </div>

            <div id="previewAdText" class="preview-box"></div>

        </div>

        <div id="audiencePreview" style="white-space:pre-line" class="hidden"></div>
        <div class="section-title">
            <h3 id="previewTargetsTitle">کانال‌های هدف</h3>
        </div>

        <div id="previewChannels" class="preview-box"></div>

        <!-- تصویر: فقط Channel و Bot -->
        <div id="previewImageSection" class="hidden">

            <div class="section-title">
                <h3>تصویر تبلیغ</h3>
            </div>

            <div class="preview-image-box">
                <img
                    id="previewAdImage"
                    alt="تصویر تبلیغ"
                >
            </div>

        </div>

        <!-- لینک مقصد: فقط Channel و Bot -->
        <div id="previewDestinationSection">

            <div class="section-title">
                <h3>لینک مقصد</h3>
            </div>

            <div
                id="previewDestination"
                class="preview-box"
                dir="ltr">
            </div>

        </div>

        <div
            id="adPreviewError"
            class="error-message">
        </div>

        <div class="preview-actions">

            <button
                type="button"
                class="primary-btn"
                id="publishAdButton">
                ادامه برای انتشار
            </button>

            <button
                type="button"
                class="secondary-btn"
                id="saveAdDraftButton">
                ذخیره پیش‌نویس
            </button>

        </div>

    </div>

</section>

<section id="campaignBudgetPage" class="hidden">

    <button class="back-btn" id="campaignBudgetBackButton">
        → بازگشت به پیش‌نمایش
    </button>

    <div class="panel">

        <h2>بودجه کمپین</h2>

        <p class="description">
            مبلغ موردنظر خود را برای کل کمپین تبلیغاتی وارد کنید.
        </p>

        <div class="wallet">
            <div class="wallet-label">موجودی قابل استفاده</div>
            <div class="wallet-amount" id="campaignAvailableBalance">۰</div>
            <div class="wallet-unit">تومان</div>
        </div>

        <div class="section-title">
            <h3>مبلغ کمپین</h3>
            <span>حداقل <span data-min-price>{{ $minimumLabel }}</span> تومان</span>
        </div>

        <input
            type="number"
            id="campaignBudgetInput"
            class="amount-input"
            min="{{ $minimumToman }}"
            step="1"
            placeholder="مثلاً {{ $minimumLabel }}"
            inputmode="numeric"
            dir="ltr"
        >

        <div class="hint">
            با ثبت نهایی، بودجه از کیف پول کسر می‌شود. در صورت رد کمپین، مبلغ کامل برمی‌گردد.
        </div>

        <div id="campaignBudgetError" class="error-message"></div>

        <button
            type="button"
            class="primary-btn"
            id="confirmCampaignBudgetButton">
            تأیید بودجه و ثبت کمپین
        </button>

    </div>

</section>




    <section id="depositPage" class="hidden">

        <button class="back-btn" id="backButton">→ بازگشت به پنل</button>

        <div class="panel" id="amountPanel">
            <h2>افزایش موجودی کیف پول</h2>
            <p class="description">
                مبلغ موردنظر خود را وارد کنید. پس از ثبت درخواست،
                اطلاعات کارت مقصد نمایش داده می‌شود.
            </p>

            <label class="input-label" for="amountInput">مبلغ شارژ به تومان</label>

            <input
                type="number"
                id="amountInput"
                class="amount-input"
                min="{{ $minimumToman }}"
                step="1"
                inputmode="numeric"
                placeholder="مثلاً {{ $minimumLabel }}"
            >

            <div class="hint">حداقل مبلغ شارژ: <span data-min-price>{{ $minimumLabel }}</span> تومان</div>

            <div id="amountError" class="error-message"></div>

            <button class="primary-btn" id="submitAmountButton">
                ادامه و دریافت اطلاعات کارت
            </button>
        </div>

        <div class="panel hidden" id="paymentPanel">
            <h2>اطلاعات پرداخت</h2>
            <p class="description">
                مبلغ زیر را به شماره کارت مقصد واریز کنید.
                سپس دکمه انتقال به ربات را بزنید و رسید را ارسال کنید.
            </p>

            <div class="holder" id="cardHolder"></div>
            <div class="card-number" id="cardNumber"></div>

            <button class="copy-btn" id="copyCardButton">
                کپی شماره کارت
            </button>

            <div class="payment-amount">
                <span id="paymentAmount"></span>
                <small>تومان</small>
            </div>

            <div class="tracking">
                کد رهگیری:
                <strong id="trackingCode"></strong>
            </div>

            <button class="primary-btn" id="goToBotButton">
                پرداخت کردم؛ ارسال رسید در ربات
            </button>

            <p class="notice">
                پس از انتقال وجه، وارد ربات شوید و تصویر رسید و شماره پیگیری
                بانکی را ارسال کنید. موجودی پس از تأیید مدیر افزایش می‌یابد.
            </p>
        </div>

    </section>
    
<section id="transactionsPage" class="hidden">

    <button class="back-btn" id="transactionsBackButton">
        → بازگشت به پنل
    </button>

    <div class="panel">
        <h2>تاریخچه تراکنش‌ها</h2>

        <p class="description">
            سوابق شارژ و تغییرات موجودی کیف پول شما
        </p>

        <div id="transactionsLoading" class="hint">
            در حال دریافت تراکنش‌ها...
        </div>

        <div id="transactionsError" class="error-message"></div>

        <div id="transactionsList"></div>

        <button
            class="primary-btn hidden"
            id="loadMoreTransactions"
        >
            نمایش تراکنش‌های بیشتر
        </button>

        <div id="transactionsEmpty" class="hint hidden">
            هنوز تراکنشی برای کیف پول شما ثبت نشده است.
        </div>
    </div>

</section>

<section id="campaignListPage" class="hidden">

    <button class="back-btn" id="campaignListBackButton">
        → بازگشت به پنل
    </button>

    <div class="panel">

        <h2>تبلیغات من</h2>

        <p class="description">
            مشاهده وضعیت و گزارش کمپین‌های تبلیغاتی شما
        </p>

        

        <div id="campaignListLoading" class="hint hidden">
            در حال دریافت تبلیغات...
        </div>

        <div id="campaignListError" class="error-message"></div>

        <div id="campaignList" class="campaign-list"></div>

        <div id="campaignListEmpty" class="hint hidden">
           هنوز هیچ تبلیغی ثبت نکرده‌اید.
        </div>

    </div>

</section>



</div>



<nav class="bottom-nav">

    <a href="#" class="nav-item active" id="homeNav">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M3 10.5 12 3l9 7.5"></path>
                <path d="M5 9.5V21h14V9.5"></path>
                <path d="M9 21v-6h6v6"></path>
            </svg>
        </span>
        خانه
    </a>
  <a href="#wallet" class="nav-item" id="walletNav">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <rect x="3" y="5" width="18" height="15" rx="2"></rect>
                <path d="M3 9h18"></path>
                <path d="M16 14h3"></path>
            </svg>
        </span>
        کیف پول
    </a>
  

    <a href="#" class="nav-item create-ad-nav" id="createAdNav">
        <span class="create-ad-icon">
            <svg viewBox="0 0 24 24">
                <path d="M12 5v14"></path>
                <path d="M5 12h14"></path>
            </svg>
        </span>
        <span>ساخت تبلیغ</span>
    </a>

    <a href="#" class="nav-item" id="campaignNav">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M4 11v2"></path>
                <path d="M7 9.5 17 5v14l-10-4.5z"></path>
                <path d="M7 14.5V19a2 2 0 0 0 2 2h1"></path>
                <path d="M19 9a4 4 0 0 0 0 6"></path>
            </svg>
        </span>
        تبلیغات
    </a>

</nav>


<!-- Story Viewer -->
<div id="storyViewer" class="story-viewer hidden">
    <div class="story-viewer-progress" id="storyProgress"></div>

    <button type="button" class="story-close" onclick="closeStoryViewer()">
        &times;
    </button>

    <div class="story-viewer-content">
        <img id="storyViewerImage" src="" alt="تصویر استوری">

        <div class="story-viewer-title" id="storyViewerTitle"></div>
        <div class="story-viewer-description" id="storyViewerDescription"></div>
    </div>

    <div class="story-navigation">
        <button type="button" id="storyPrevious"></button>
        <button type="button" id="storyNext"></button>
    </div>
</div>

@include('partials.ad-performance')
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<script>
@include('partials.ad-text-optimizer-script')
</script>

<script>
    const statusBox = document.getElementById('status');

    const tg = window.Telegram?.WebApp || null;

if (tg) {
    tg.ready();
    tg.expand();
}

const initData = tg?.initData || '';

    const dashboard = document.getElementById('dashboard');
    const depositPage = document.getElementById('depositPage');
    const transactionsPage = document.getElementById('transactionsPage');

    let currentTrackingCode = '';
    let currentCardNumber = '';
    let currentAmount = 0;

    // وضعیت تاریخچه تراکنش‌ها
    let transactionsPageNumber = 1;
    let transactionsHasMore = false;
    let transactionsLoading = false;

    // فرمت مبلغ
    const formatMoney = (amount) => {
        return new Intl.NumberFormat('fa-IR').format(amount || 0);
    };

    // فرمت تاریخ شمسی
    const transactionDateFormatter = new Intl.DateTimeFormat('fa-IR', {
        dateStyle: 'medium',
        timeStyle: 'short',
        calendar: 'persian',
        timeZone: 'Asia/Tehran'
    });
    // عنوان انواع تراکنش
    function getTransactionType(type) {
        const types = {
            admin_credit: 'افزایش دستی',
            admin_debit: 'کاهش دستی',
            deposit: 'شارژ کیف پول',
            campaign: 'هزینه کمپین',
            campaign_reserve: 'سابقه رزرو قبلی',
            reserve_release: 'رفع رزرو قبلی',
            purchase: 'خرید سرویس',
            refund: 'بازگشت وجه',
            withdrawal: 'برداشت'
        };

        return types[type] || 'تراکنش کیف پول';
    }

    // جلوگیری از تزریق HTML در اطلاعات دریافتی
    function escapeTransactionText(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[character]);
    }
    let availableWalletBalance = 0;
    let minimumToman = {{ $minimumToman }};
    let priceRequest = 0;
    async function refreshPrice() {
        const ticket = ++priceRequest;
        try {
            const response = await fetch('/api/telegram/mini-app/pricing', {
                cache: 'no-store', headers: {Accept: 'application/json'},
                signal: typeof AbortSignal !== 'undefined' && AbortSignal.timeout ? AbortSignal.timeout(4500) : undefined
            });
            if (!response.ok) return;
            const data = await response.json();
            if (ticket === priceRequest) applyMinimum(data.minimum_amount);
        } catch (_) {
            // The submission endpoints also check the current price.
        }
    }
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refreshPrice();
    });
    window.addEventListener('pageshow', event => { if (event.persisted) refreshPrice(); });
    function applyMinimum(value) {
        if (!Number.isSafeInteger(value) || value <= 0) return;
        minimumToman = value;
        const label = formatMoney(value);
        document.querySelectorAll('[data-min-price]').forEach(el => el.textContent = label);
        for (const id of ['amountInput', 'campaignBudgetInput']) {
            const field = document.getElementById(id);
            field.min = String(value);
            field.placeholder = 'مثلاً ' + label;
        }
    }

    // احراز هویت کاربر
   async function authenticate() {
    // if (!initData) {
    //     statusBox.classList.add('error');
    //     statusBox.innerText = 'این صفحه باید از داخل تلگرام باز شود.';
    //     return;
    

    try {
        const response = await fetch('/api/telegram/mini-app/auth', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
          credentials: 'same-origin',
body: JSON.stringify({
    init_data: initData || ''
})
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'احراز هویت ناموفق بود.');
        }

        applyMinimum(data.minimum_amount);
        // ذخیره موجودی قابل استفاده برای صفحه بودجه کمپین
        availableWalletBalance =
            Number(data.wallet.available_balance) || 0;

        // نمایش نام کاربر
        document.getElementById('welcomeName').innerText =
            'سلام ' + (data.user.first_name || 'دوست عزیز') + ' 👋';

        // نمایش موجودی قابل استفاده
        document.getElementById('walletBalance').innerText =
            formatMoney(availableWalletBalance);

        // نمایش آمار تبلیغات
        document.getElementById('totalCampaignsCount').innerText =
            formatMoney(data.campaigns.total);

        document.getElementById('activeCampaignsCount').innerText =
            formatMoney(data.campaigns.active);
        
        const recentCampaignContainer =
    document.getElementById('recentCampaignContainer');

if (recentCampaignContainer) {

    const latestCampaign = data.campaigns.latest;

    if (!latestCampaign) {

        recentCampaignContainer.innerHTML = `
            <div class="empty">
                <strong>هنوز تبلیغی ثبت نکرده‌اید</strong>
                تبلیغات شما در این قسمت نمایش داده می‌شوند.
            </div>
        `;

    } else {

        const statusLabels = {
            draft: 'پیش‌نویس',
            pending: 'در انتظار بررسی',
            approved: 'تأیید شده',
            active: 'در حال اجرا',
            completed: 'تکمیل شده',
            rejected: 'رد شده'
        };

        const statusClasses = {
            draft: 'status-draft',
            pending: 'status-pending',
            approved: 'status-approved',
            active: 'status-active',
            completed: 'status-completed',
            rejected: 'status-rejected'
        };

        recentCampaignContainer.innerHTML = `
            <div class="campaign-card">

                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                    <h3>${latestCampaign.title || `کمپین شماره ${latestCampaign.id}`}</h3>

                    <span class="campaign-status ${statusClasses[latestCampaign.status] || ''}">
                        ${statusLabels[latestCampaign.status] || latestCampaign.status}
                    </span>
                </div>

                <p>${latestCampaign.ad_text || ''}</p>

                <div class="campaign-details">
                    بودجه: ${formatMoney(latestCampaign.budget || 0)} تومان
                    |
                    کانال‌ها: ${latestCampaign.targets_count || 0}
                </div>

            </div>
        `;
    }
}

        // نمایش داشبورد
        statusBox.classList.add('hidden');
        dashboard.classList.remove('hidden');
        loadStories();

    } catch (error) {
        console.error(error);
        statusBox.classList.add('error');
        statusBox.innerText = '❌ ' + error.message;
    }
}
// دریافت و نمایش استوری‌های فعال
async function loadStories() {
    const section = document.getElementById('storiesSection');
    const container = document.getElementById('storiesList');

    if (!section || !container) return;

    try {
        const response = await fetch('/api/telegram/mini-app/stories', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                init_data: initData || ''
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success || !Array.isArray(data.stories)) {
            throw new Error(data.message || 'دریافت استوری‌ها ناموفق بود.');
        }

        if (data.stories.length === 0) {
            section.style.display = 'none';
            return;
        }

        container.innerHTML = '';

        data.stories.forEach(story => {
            if (!Array.isArray(story.images) || story.images.length === 0) {
                return;
            }

            const item = document.createElement('div');
            item.className = 'story-item';

            const avatar = document.createElement('div');
            avatar.className = 'story-avatar';

            const image = document.createElement('img');
            image.src = story.images[0].url;
            image.alt = story.title || 'استوری تبلیغاتی';
            image.loading = 'lazy';

            const title = document.createElement('span');
            title.className = 'story-title';
            title.textContent = story.title || 'نمونه تبلیغ';

            avatar.appendChild(image);
            item.appendChild(avatar);
            item.appendChild(title);

            item.addEventListener('click', () => {
                openStoryViewer(data.stories, story.id);
            });

            container.appendChild(item);
        });

        section.style.display =
            container.children.length ? 'block' : 'none';

    } catch (error) {
        console.error('Stories loading error:', error);
        section.style.display = 'none';
    }
}
// وضعیت نمایشگر استوری
let storyData = [];
let currentStoryIndex = 0;
let currentStoryImageIndex = 0;
let storyTimer = null;
const STORY_DURATION = 5000;

// باز کردن نمایشگر استوری
function openStoryViewer(stories, storyId) {
    storyData = stories;

    currentStoryIndex = stories.findIndex(
        story => Number(story.id) === Number(storyId)
    );

    if (currentStoryIndex < 0) return;

    currentStoryImageIndex = 0;

    document.getElementById('storyViewer').classList.remove('hidden');

    showStoryImage();
}

// نمایش تصویر فعلی
function showStoryImage() {
    clearTimeout(storyTimer);

    const story = storyData[currentStoryIndex];

    if (!story || !story.images?.length) {
        closeStoryViewer();
        return;
    }

    const image = story.images[currentStoryImageIndex];

    document.getElementById('storyViewerImage').src = image.url;
    document.getElementById('storyViewerTitle').textContent =
        story.title || '';

    document.getElementById('storyViewerDescription').textContent =
        story.description || '';

    const progress = document.getElementById('storyProgress');
    progress.innerHTML = '';

    story.images.forEach((item, index) => {
        const segment = document.createElement('div');
        segment.className = 'story-progress-segment';

        const fill = document.createElement('div');
        fill.className = 'story-progress-fill';

        if (index < currentStoryImageIndex) {
            fill.style.width = '100%';
        } else if (index === currentStoryImageIndex) {
            fill.style.width = '0%';
            fill.style.transition = `width ${STORY_DURATION}ms linear`;

            requestAnimationFrame(() => {
                fill.style.width = '100%';
            });
        }

        segment.appendChild(fill);
        progress.appendChild(segment);
    });

    storyTimer = setTimeout(nextStoryImage, STORY_DURATION);
}

// تصویر بعدی
function nextStoryImage() {
    clearTimeout(storyTimer);

    const story = storyData[currentStoryIndex];

    if (currentStoryImageIndex < story.images.length - 1) {
        currentStoryImageIndex++;
        showStoryImage();
        return;
    }

    if (currentStoryIndex < storyData.length - 1) {
        currentStoryIndex++;
        currentStoryImageIndex = 0;
        showStoryImage();
        return;
    }

    closeStoryViewer();
}

// تصویر قبلی
function previousStoryImage() {
    clearTimeout(storyTimer);

    if (currentStoryImageIndex > 0) {
        currentStoryImageIndex--;
        showStoryImage();
        return;
    }

    if (currentStoryIndex > 0) {
        currentStoryIndex--;
        currentStoryImageIndex =
            storyData[currentStoryIndex].images.length - 1;
        showStoryImage();
    }
}

// بستن نمایشگر
function closeStoryViewer() {
    clearTimeout(storyTimer);

    document.getElementById('storyViewer').classList.add('hidden');
    document.getElementById('storyViewerImage').src = '';
}

// دکمه‌های جابه‌جایی استوری
const storyNextButton = document.getElementById('storyNext');
const storyPreviousButton = document.getElementById('storyPrevious');

if (storyNextButton) {
    storyNextButton.addEventListener('click', nextStoryImage);
}

if (storyPreviousButton) {
    storyPreviousButton.addEventListener('click', previousStoryImage);
}
    // نمایش صفحه افزایش موجودی
    function showDepositPage() {
        dashboard.classList.add('hidden');
        transactionsPage?.classList.add('hidden');
        depositPage.classList.remove('hidden');

        document.getElementById('amountPanel').classList.remove('hidden');
        document.getElementById('paymentPanel').classList.add('hidden');
        document.getElementById('amountError').innerText = '';
        document.getElementById('amountInput').value = '';
    }

    // بازگشت به پنل اصلی
 // بازگشت به پنل اصلی
// بازگشت به پنل اصلی
function showDashboard() {
    depositPage.classList.add('hidden');
    transactionsPage?.classList.add('hidden');
    campaignListPage?.classList.add('hidden');
    createCampaignPage?.classList.add('hidden');
    channelTargetPage?.classList.add('hidden');

    dashboard.classList.remove('hidden');

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

    // ثبت درخواست شارژ
    document.getElementById('depositButton').addEventListener('click', showDepositPage);

    document.getElementById('backButton').addEventListener('click', showDashboard);

    document.getElementById('submitAmountButton').addEventListener('click', async () => {
        const button = document.getElementById('submitAmountButton');
        const errorBox = document.getElementById('amountError');

        const amount = Number(document.getElementById('amountInput').value);

        errorBox.innerText = '';

        if (button.disabled) return;
        button.disabled = true;
        const previousMinimum = minimumToman;
        try { await refreshPrice(); } finally { button.disabled = false; }
        if (previousMinimum !== minimumToman) {
            errorBox.textContent = "تعرفه تغییر کرد. مبلغ جدید را بررسی و دوباره تأیید کنید.";
            return;
        }
        if (!Number.isSafeInteger(amount) || amount < minimumToman) {
            errorBox.innerText = 'حداقل مبلغ شارژ ' + formatMoney(minimumToman) + ' تومان است.';
            return;
        }

        button.classList.add('loading');
        button.innerText = 'در حال ثبت درخواست...';
        button.disabled = true;

        try {
            const response = await fetch('/api/telegram/mini-app/deposit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    init_data: initData || '',
                    amount: amount
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                applyMinimum(data.minimum_amount);
                throw new Error(data.message || 'ثبت درخواست ناموفق بود.');
            }

            currentTrackingCode = data.deposit.tracking_code;
            currentCardNumber = data.payment.card_number;
            currentAmount = data.deposit.amount;

            document.getElementById('cardHolder').innerText =
                'به نام ' + data.payment.card_holder;

            document.getElementById('cardNumber').innerText =
                currentCardNumber;

            document.getElementById('paymentAmount').innerText =
                formatMoney(currentAmount);

            document.getElementById('trackingCode').innerText =
                currentTrackingCode;

            document.getElementById('amountPanel').classList.add('hidden');
            document.getElementById('paymentPanel').classList.remove('hidden');

        } catch (error) {
            errorBox.innerText = error.message;

        } finally {
            button.classList.remove('loading');
            button.disabled = false;
            button.innerText = 'ادامه و دریافت اطلاعات کارت';
        }
    });

    // کپی شماره کارت
    document.getElementById('copyCardButton').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(currentCardNumber);
            document.getElementById('copyCardButton').innerText =
                'شماره کارت کپی شد ✓';

        } catch (error) {
            tg.showAlert('امکان کپی شماره کارت وجود ندارد.');
        }
    });

    // انتقال به ربات برای ارسال رسید
    document.getElementById('goToBotButton').addEventListener('click', () => {
        if (!currentTrackingCode) {
            tg.showAlert('کد رهگیری درخواست پیدا نشد.');
            return;
        }

        const botUrl =
            'https://t.me/ads_bamabot?start=deposit_' +
            encodeURIComponent(currentTrackingCode);

        tg.openTelegramLink(botUrl);
    });

    // -------------------------------
    // تاریخچه تراکنش‌های کیف پول
    // -------------------------------

    function renderTransaction(transaction) {
        const isPositive = ['deposit', 'refund', 'admin_credit'].includes(transaction.type);

        const historical = ['campaign_reserve','reserve_release'].includes(transaction.type);
        const amountText = historical ? 'بدون تغییر مانده' : (isPositive ? '+' : '-') +
            formatMoney(transaction.amount);

        const date = transaction.created_at
            ? transactionDateFormatter.format(new Date(transaction.created_at))
            : 'نامشخص';

        const description = transaction.description
            ? escapeTransactionText(transaction.description)
            : getTransactionType(transaction.type);

        return `
            <div class="transaction-item">
                <div class="transaction-info">
                    <strong>${escapeTransactionText(getTransactionType(transaction.type))}</strong>
                    <small>${date}</small>
                    <small>${description}</small>
                </div>

                <div class="transaction-amount ${historical ? '' : isPositive ? 'positive' : 'negative'}">
                    <strong>${amountText}</strong>
                    <small>موجودی: ${formatMoney(transaction.balance_after)} تومان</small>
                </div>
            </div>
        `;
    }

    async function loadTransactions(reset = false) {
        if (transactionsLoading) return;

        if (reset) {
            transactionsPageNumber = 1;
            transactionsHasMore = false;

            document.getElementById('transactionsList').innerHTML = '';
            document.getElementById('transactionsError').innerText = '';
            document.getElementById('transactionsEmpty').classList.add('hidden');
        }

        const loadingBox = document.getElementById('transactionsLoading');
        const errorBox = document.getElementById('transactionsError');
        const loadMoreButton = document.getElementById('loadMoreTransactions');
        const emptyBox = document.getElementById('transactionsEmpty');

        transactionsLoading = true;
        loadingBox.classList.remove('hidden');
        loadMoreButton.classList.add('hidden');

        try {
            const response = await fetch('/api/telegram/mini-app/transactions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    init_data: initData || '',
                    page: transactionsPageNumber
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(
                    data.message || 'دریافت تاریخچه تراکنش‌ها ناموفق بود.'
                );
            }

            const transactions = data.transactions || [];

            if (transactions.length === 0 && transactionsPageNumber === 1) {
                emptyBox.classList.remove('hidden');
            } else {
                document.getElementById('transactionsList').insertAdjacentHTML(
                    'beforeend',
                    transactions.map(renderTransaction).join('')
                );
            }

            transactionsHasMore = data.pagination.has_more;
            transactionsPageNumber++;

            if (transactionsHasMore) {
                loadMoreButton.classList.remove('hidden');
            }

        } catch (error) {
            console.error(error);
            errorBox.innerText = error.message;

        } finally {
            transactionsLoading = false;
            loadingBox.classList.add('hidden');
        }
    }

    // ورود به صفحه تاریخچه
    function showTransactionsPage() {
        dashboard.classList.add('hidden');
        depositPage.classList.add('hidden');
        transactionsPage.classList.remove('hidden');

        loadTransactions(true);
    }

    // دکمه بازگشت از تاریخچه
    document.getElementById('transactionsBackButton')
        ?.addEventListener('click', showDashboard);

    // دریافت تراکنش‌های بیشتر
    document.getElementById('loadMoreTransactions')
        ?.addEventListener('click', () => {
            if (transactionsHasMore) {
                loadTransactions();
            }
        });

    // دکمه ورود به تاریخچه در پنل
    document.getElementById('transactionsButton')
        ?.addEventListener('click', showTransactionsPage);

    // -------------------------------
    // منوی پایین Mini App
    // -------------------------------

    document.getElementById('walletNav').addEventListener('click', (event) => {
        event.preventDefault();

        if (dashboard.classList.contains('hidden')) {
            showDashboard();
        }

        document.getElementById('wallet').scrollIntoView({
            behavior: 'smooth'
        });
    });

    document.getElementById('homeNav').addEventListener('click', (event) => {
        event.preventDefault();

        showDashboard();

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });


    // -------------------------------
// صفحه فهرست تبلیغات
// -------------------------------

const campaignListPage = document.getElementById('campaignListPage');
const campaignList = document.getElementById('campaignList');
const campaignListLoading = document.getElementById('campaignListLoading');
const campaignListError = document.getElementById('campaignListError');
const campaignListEmpty = document.getElementById('campaignListEmpty');
const campaignListBackButton = document.getElementById('campaignListBackButton');

let selectedCampaignStatus = 'all';

function getCampaignStatusLabel(status) {
    const labels = {
        draft: 'پیش‌نویس',
        pending: 'در انتظار تأیید',
        approved: 'تأییدشده',
        active: 'فعال',
        completed: 'تکمیل‌شده',
        rejected: 'ردشده'
    };

    return labels[status] || status;
}

function getCampaignStatusClass(status) {
    const classes = {
        draft: 'status-draft',
        pending: 'status-pending',
        approved: 'status-approved',
        active: 'status-active',
        completed: 'status-completed',
        rejected: 'status-rejected'
    };

    return classes[status] || '';
}


let campaignsRequestNo = 0;
let statsPageState = null;
let statsRefreshing = false;
async function refreshVisibleStats(){
    if(statsRefreshing || !statsPageState || document.hidden || !campaignListPage.getClientRects().length)return;
    const {seq,status,page,loaded}=statsPageState;
    if(Date.now()-loaded < 5*60000)return;
    statsRefreshing=true;
    try{
        const res=await fetch('/api/telegram/mini-app/campaigns/list',{
            method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},
            body:JSON.stringify({init_data:initData||'',status,page})
        });
        if(!res.ok)return;
        const data=await res.json();
        if(seq!==campaignsRequestNo||!data.success)return;
        statsPageState.loaded=Date.now();
        for(const c of data.campaigns){
            const card=campaignList.querySelector('[data-stat-id="'+Number(c.id)+'"]');
            if(!card)continue;
            const old=card.querySelector('.ap-box');
            if(!c.report){old?.remove();continue;}
            const open=old?.querySelector('details')?.open;
            const metric=old?.querySelector('select')?.value;
            if(old)old.outerHTML=window.performanceBox(c.report);
            else card.insertAdjacentHTML('beforeend',window.performanceBox(c.report));
            window.bindPerformanceBox(card,c.report);
            const details=card.querySelector('.ap-box details');
            if(open && details){
                details.open=true;
                const sel=details.querySelector('select');
                sel.value=metric;sel.onchange();
            }
        }
    } catch { /* Keep the last rendered data on connectivity loss. */ }
    finally {statsRefreshing=false}
}
setInterval(refreshVisibleStats,60000);
document.addEventListener('visibilitychange',refreshVisibleStats);
async function loadCampaigns(status = 'all', page = 1) {
    const seq = ++campaignsRequestNo;
    statsPageState=null;
    campaignList.innerHTML = '';
    campaignListError.textContent = '';
    campaignListEmpty.classList.add('hidden');
    campaignListLoading.classList.remove('hidden');

    try {
        const response = await fetch('/api/telegram/mini-app/campaigns/list', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                init_data: initData || '',
                status: status,
                page
            })
        });
        const data = await response.json();
        if(seq !== campaignsRequestNo)return;

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || 'دریافت تبلیغات ناموفق بود.'
            );
        }

        if (!data.campaigns || data.campaigns.length === 0) {
            campaignListEmpty.classList.remove('hidden');
            return;
        }

        statsPageState={seq,status,page,loaded:Date.now()};
        data.campaigns.forEach(campaign => {
            const card = document.createElement('div');
            card.className = 'campaign-card';
            card.dataset.statId=campaign.id;

            const title = document.createElement('h3');
            title.textContent =
                campaign.title || `کمپین شماره ${campaign.id}`;

            const status = document.createElement('span');
            status.className =
             `campaign-status ${getCampaignStatusClass(campaign.status)}`;
            status.textContent =
                getCampaignStatusLabel(campaign.status);

            const description = document.createElement('p');
            description.textContent = campaign.ad_text || '';

            const details = document.createElement('div');
            details.className = 'campaign-details';

            details.textContent =
                (campaign.report ? '' : `بودجه: ${formatMoney(campaign.budget || 0)} تومان | `) +
                `${campaign.target_type==='bot'?'ربات‌ها':campaign.target_type==='search'?'مقصد':'کانال‌ها'}: ${campaign.targets_count || 0}`;

           card.append(title, status, description, details);
           if(campaign.target_type==='users'){
               const summary=document.createElement('p');
               summary.textContent='👥 کاربران · '+campaign.audience_summary;
               card.append(summary);
           }

// نمایش گزارش کمپین
if (
    ['pending', 'approved', 'active', 'completed'].includes(campaign.status) &&
    campaign.report
) {
    card.insertAdjacentHTML('beforeend',window.performanceBox(campaign.report));
    window.bindPerformanceBox(card,campaign.report);
    // دکمه مشاهده تبلیغ زنده
if (/^https:\/\//i.test(campaign.report.telegram_ads_live_url || '')) {
    const liveAdButton = document.createElement('a');

    liveAdButton.href = campaign.report.telegram_ads_live_url;
    liveAdButton.target = '_blank';
    liveAdButton.rel = 'noopener noreferrer';
    liveAdButton.className = 'live-ad-button';
    liveAdButton.textContent = '🔗 مشاهده تبلیغ زنده';

    liveAdButton.addEventListener('click', (event) => {
        event.stopPropagation();
    });

    card.appendChild(liveAdButton);
}
}

if (campaign.status === 'draft') {
    card.classList.add('draft-editable');
    card.style.cursor = 'pointer';

    card.addEventListener('click', () => {
        openDraftCampaign(campaign.id);
    });
}

campaignList.appendChild(card);
        });

        if(data.pagination?.last_page>1){
            const pager=document.createElement('div');
            pager.style.cssText='display:flex;justify-content:space-between;gap:8px;align-items:center';
            for(const step of [-1,0,1]){
                const node=document.createElement(step?'button':'span');
                node.textContent=step===0?formatMoney(page)+' / '+formatMoney(data.pagination.last_page):step<0?'قبلی':'بعدی';
                if(step){
                    node.type='button';
                    node.style.cssText='color:inherit;background:#8599aa22;padding:9px 13px;border:0;border-radius:10px;font:inherit';
                    node.disabled=page+step<1||page+step>data.pagination.last_page;
                    if(node.disabled)node.style.opacity='.45';
                    node.onclick=()=>{loadCampaigns(status,page+step);window.scrollTo(0,0)};
                }
                pager.append(node);
            }
            campaignList.append(pager);
        }
    } catch (error) {
        if(seq!==campaignsRequestNo)return;
        console.error(error);
        campaignListError.textContent = error.message;

    } finally {
        if(seq===campaignsRequestNo)campaignListLoading.classList.add('hidden');
    }
}

function showCampaignList(status = 'all') {

    dashboard.classList.add('hidden');
    depositPage.classList.add('hidden');
    transactionsPage?.classList.add('hidden');
    createCampaignPage?.classList.add('hidden');
    channelTargetPage?.classList.add('hidden');
    botTargetPage?.classList.add('hidden');

    campaignListPage.classList.remove('hidden');

    loadCampaigns(status);

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}


// -------------------------------
// رویدادهای صفحه فهرست تبلیغات
// -------------------------------

// کلیک روی کارت کل تبلیغات


// فیلتر وضعیت کمپین‌ها



// بازگشت از فهرست تبلیغات
campaignListBackButton?.addEventListener('click', showDashboard);

// منوی پایین تبلیغات
document.getElementById('campaignNav')
    ?.addEventListener('click', event => {
        event.preventDefault();
        showCampaignList('all');
    });
    // دکمه مرکزی ساخت تبلیغ
document.getElementById('createAdNav')
    ?.addEventListener('click', event => {
        event.preventDefault();

        document.getElementById('createCampaignButton')?.click();
    });

   // صفحه ساخت تبلیغ


// صفحات و دکمه‌های تبلیغات
const createCampaignPage = document.getElementById('createCampaignPage');
const channelTargetPage = document.getElementById('channelTargetPage');
const botTargetPage = document.getElementById('botTargetPage');
const botBackButton = document.getElementById('botBackButton');
const botInput = document.getElementById('botUsernameInput');
const addBotButton = document.getElementById('addBotButton');
const botInputError = document.getElementById('botInputError');

const selectedBotsList = document.getElementById('selectedBotsList');
const selectedBotsCount = document.getElementById('selectedBotsCount');
const noSelectedBots = document.getElementById('noSelectedBots');
const botTargetSummary = document.getElementById('botTargetSummary');

const continueBotButton = document.getElementById('continueBotButton');
const continueBotError = document.getElementById('continueBotError');

let selectedBots = [];
const searchKeywordsPage = document.getElementById('searchKeywordsPage');
const searchKeywordInput = document.getElementById('searchKeywordInput');
const searchDestinationPage =
    document.getElementById('searchDestinationPage');

const searchDestinationBackButton =
    document.getElementById('searchDestinationBackButton');

const continueSearchDestinationButton =
    document.getElementById('continueSearchDestinationButton');
const addSearchKeywordButton = document.getElementById('addSearchKeywordButton');
const searchKeywordError = document.getElementById('searchKeywordError');
const selectedSearchKeywordsList = document.getElementById('selectedSearchKeywordsList');
const searchKeywordsCount = document.getElementById('searchKeywordsCount');
const noSearchKeywords = document.getElementById('noSearchKeywords');
const continueSearchKeywordsButton = document.getElementById('continueSearchKeywordsButton');
const continueSearchKeywordsError = document.getElementById('continueSearchKeywordsError');
const searchKeywordsBackButton = document.getElementById('searchKeywordsBackButton');


const searchDestinationInput =
    document.getElementById('searchDestinationInput');

const searchDestinationError =
    document.getElementById('searchDestinationError');

let selectedSearchDestinationType = null;
let selectedSearchDestination = '';
document.querySelectorAll('[data-search-destination-type]').forEach((button) => {
    button.addEventListener('click', () => {
        selectedSearchDestinationType =
            button.dataset.searchDestinationType;

        document
            .querySelectorAll('[data-search-destination-type]')
            .forEach((item) => {
                item.classList.remove('selected');
            });

        button.classList.add('selected');

        searchDestinationError.textContent = '';
    });
});

function normalizeSearchDestination(value) {
    let destination = value.trim();

    if (!destination) {
        return null;
    }

    destination = destination.replace(/\/+$/, '');

    const usernameMatch = destination.match(
        /^(?:https?:\/\/)?(?:www\.)?t\.me\/([a-zA-Z0-9_]{5,32})$/i
    );

    if (usernameMatch) {
        return '@' + usernameMatch[1];
    }

    if (destination.startsWith('@')) {
        destination = destination.substring(1);
    }

    if (/^[a-zA-Z0-9_]{5,32}$/.test(destination)) {
        return '@' + destination;
    }

    return null;
}
let selectedSearchKeywords = [];
function renderSelectedSearchKeywords() {
    selectedSearchKeywordsList.innerHTML = '';

    searchKeywordsCount.textContent =
        `${formatMoney(selectedSearchKeywords.length)} از ۱۰`;

    if (selectedSearchKeywords.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'hint';
        empty.id = 'noSearchKeywords';
        empty.textContent = 'هنوز عبارتی اضافه نکرده‌اید.';
        selectedSearchKeywordsList.appendChild(empty);
        return;
    }

    selectedSearchKeywords.forEach((keyword, index) => {
        const item = document.createElement('div');
        item.className = 'selected-target-item';

        const text = document.createElement('span');
        text.textContent = keyword;

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'target-remove-btn';
        removeButton.textContent = 'حذف';

        removeButton.addEventListener('click', () => {
            selectedSearchKeywords.splice(index, 1);
            renderSelectedSearchKeywords();
        });

        item.appendChild(text);
        item.appendChild(removeButton);

        selectedSearchKeywordsList.appendChild(item);
    });
}

function addSearchKeyword() {
    searchKeywordError.textContent = '';

    const keyword = searchKeywordInput.value.trim();

    if (!keyword) {
        searchKeywordError.textContent = 'عبارت جستجو را وارد کنید.';
        return;
    }

    if (keyword.length > 255) {
        searchKeywordError.textContent =
            'عبارت جستجو نمی‌تواند بیشتر از ۲۵۵ کاراکتر باشد.';
        return;
    }

    if (selectedSearchKeywords.length >= 10) {
        searchKeywordError.textContent =
            'حداکثر ۱۰ کلمه یا عبارت جستجو می‌توانید اضافه کنید.';
        return;
    }

    const normalizedKeyword = keyword.toLocaleLowerCase('fa-IR');

    const alreadyExists = selectedSearchKeywords.some(
        item => item.toLocaleLowerCase('fa-IR') === normalizedKeyword
    );

    if (alreadyExists) {
        searchKeywordError.textContent =
            'این عبارت قبلاً اضافه شده است.';
        return;
    }

    selectedSearchKeywords.push(keyword);

    searchKeywordInput.value = '';
    searchKeywordInput.focus();

    renderSelectedSearchKeywords();
}

addSearchKeywordButton.addEventListener('click', addSearchKeyword);

searchKeywordInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        event.preventDefault();
        addSearchKeyword();
    }
});

continueSearchKeywordsButton.addEventListener('click', () => {
    continueSearchKeywordsError.textContent = '';

    if (selectedSearchKeywords.length === 0) {
        continueSearchKeywordsError.textContent =
            'حداقل یک عبارت جستجو وارد کنید.';
        return;
    }

    searchKeywordsPage.classList.add('hidden');
    searchDestinationPage.classList.remove('hidden');

    searchDestinationError.textContent = '';
    searchDestinationInput.value =
        selectedSearchDestination || '';

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});
searchDestinationBackButton.addEventListener('click', () => {
    searchDestinationPage.classList.add('hidden');
    searchKeywordsPage.classList.remove('hidden');

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});

searchKeywordsBackButton.addEventListener('click', () => {
    searchKeywordsPage.classList.add('hidden');
    createCampaignPage.classList.remove('hidden');

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});

renderSelectedSearchKeywords();
// نام کمپین
const campaignTitleInput = document.getElementById('campaignTitleInput');
const campaignTitleError = document.getElementById('campaignTitleError');

let campaignTitle = '';
let editingCampaignId = null;
let selectedTargetType = 'channel';
const audiencePanel = document.getElementById('userAudience');
const audienceAll = document.getElementById('audienceAll');
const bankButton = document.getElementById('openChannelBankButton');
const bankAnchor = document.createComment('channel bank');
bankButton.before(bankAnchor);
const audienceInputs = group => Array.from(audiencePanel.querySelectorAll('input[name="ua_'+group+'"]'));
const checkedAudience = group => audienceInputs(group).filter(input=>input.checked);
const supportsPhoto = () => ['channel','users'].includes(selectedTargetType);
let removeSavedPhoto = false;
function refreshAudience(){
    const users = selectedTargetType === 'users';
    adImageInput.accept=users?'image/jpeg,image/png':'image/*';
    document.getElementById('photoHint').textContent=users?'JPEG یا PNG، حداقل ۶۴۰ × ۳۶۰ پیکسل، حداکثر ۵ مگابایت. تصویر به نسبت ۱۶:۹ برش می‌خورد.':'تصویر افقی با نسبت ۱۶:۹ انتخاب کنید.';
    audiencePanel.classList.toggle('hidden',!users);
    document.getElementById('channelOnlyHeader').classList.toggle('hidden',users);
    document.getElementById('bankHeading').classList.toggle('hidden',users);
    if(users) document.getElementById('uaBankSlot').append(bankButton);
    else bankAnchor.after(bankButton);
    audienceAll.textContent = audienceInputs('country_codes').every(input=>input.checked) ? 'لغو انتخاب همه' : 'انتخاب همه';
    continueChannelError.textContent = '';
}
function loadAudience(data){
    for(const group of ['country_codes','language_codes','device']){
        for(const input of audienceInputs(group)){
            input.checked = !data ? input.defaultChecked :
                group==='device' ? data.device===input.value : data[group].includes(input.value);
        }
    }
    refreshAudience();
}
audienceAll.addEventListener('click',()=>{
    const inputs=audienceInputs('country_codes');
    const select=!inputs.every(input=>input.checked);
    inputs.forEach(input=>input.checked=select);
    refreshAudience();
});
audiencePanel.addEventListener('change',refreshAudience);
function appendAudience(form){
    if(supportsPhoto() && removeSavedPhoto) form.append('remove_image','1');
    if(selectedTargetType!=='users') return;
    for(const group of ['country_codes','language_codes']){
        checkedAudience(group).forEach(input=>form.append('audience['+group+'][]',input.value));
    }
    form.append('audience[device]',checkedAudience('device')[0].value);
}
function previewAudience(){
    const preview=document.getElementById('audiencePreview');
    preview.classList.toggle('hidden',selectedTargetType!=='users');
    if(selectedTargetType!=='users') return;
    const labels=group=>checkedAudience(group).map(input=>input.dataset.label).join('، ');
    preview.textContent='کشورها: '+labels('country_codes')+'\nزبان تلگرام: '+labels('language_codes')+
        '\nدستگاه: '+labels('device')+'\nپس از ثبت در تلگرام ادز، امکان تغییر مخاطبان وجود ندارد.';
}


function validateCampaignTitle() {
    const title = campaignTitleInput.value.trim();

    campaignTitleError.textContent = '';

    if (!title) {
        campaignTitleError.textContent = 'لطفاً نام کمپین را وارد کنید.';
        campaignTitleInput.focus();
        return false;
    }

    if (title.length < 3) {
        campaignTitleError.textContent = 'نام کمپین باید حداقل ۳ کاراکتر باشد.';
        campaignTitleInput.focus();
        return false;
    }

    if (title.length > 100) {
        campaignTitleError.textContent = 'نام کمپین نمی‌تواند بیشتر از ۱۰۰ کاراکتر باشد.';
        campaignTitleInput.focus();
        return false;
    }

    campaignTitle = title;

    return true;
}

const campaignBackButton = document.getElementById('campaignBackButton');
const channelBackButton = document.getElementById('channelBackButton');

const channelInput = document.getElementById('channelUsernameInput');
const addChannelButton = document.getElementById('addChannelButton');
const channelInputError = document.getElementById('channelInputError');
// عناصر پنجره بانک کانال‌ها
const openChannelBankButton = document.getElementById('openChannelBankButton');
const channelBankModal = document.getElementById('channelBankModal');
const channelBankClose = document.getElementById('channelBankClose');
const channelBankDone = document.getElementById('channelBankDone');
const channelBankSearchInput = document.getElementById('channelBankSearchInput');
const channelBankCategories = document.getElementById('channelBankCategories');
const channelBankList = document.getElementById('channelBankList');
const channelBankEmpty = document.getElementById('channelBankEmpty');
const channelBankSelectedCount = document.getElementById('channelBankSelectedCount');

// وضعیت بانک کانال‌ها
let recommendedChannelsLoaded = false;
let recommendedChannelsLoading = false;
let recommendedChannelsCategories = [];
let selectedBankCategory = null;

const selectedChannelsList = document.getElementById('selectedChannelsList');
const selectedChannelsCount = document.getElementById('selectedChannelsCount');
const noSelectedChannels = document.getElementById('noSelectedChannels');

const channelTargetSummary = document.getElementById('channelTargetSummary');
const continueChannelButton = document.getElementById('continueChannelButton');
const continueChannelError = document.getElementById('continueChannelError');

// نگهداری موقت کانال‌های انتخاب‌شده
let selectedChannels = [];

// نمایش صفحه انتخاب نوع تبلیغ
function showCreateCampaignPage() {
    dashboard.classList.add('hidden');
    depositPage.classList.add('hidden');
    transactionsPage?.classList.add('hidden');
    channelTargetPage.classList.add('hidden');
    botTargetPage.classList.add('hidden');
    searchKeywordsPage.classList.add('hidden');
    searchDestinationPage.classList.add('hidden');
    createCampaignPage.classList.remove('hidden');

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}
// باز کردن صفحه ساخت تبلیغ
document.getElementById('createCampaignButton').addEventListener('click', () => {

    // ریست اطلاعات کمپین جدید
    editingCampaignId = null;
    campaignIdForPublishing = null;

    campaignTitle = '';
    campaignTitleInput.value = '';
    campaignTitleError.textContent = '';

    selectedTargetType = 'channel';
    loadAudience(null);
    removeSavedPhoto=false;
    adImageInput.value='';
    adImagePreview.removeAttribute('src');
    adImagePreviewBox.classList.add('hidden');
    adTextInput.value='';
    adTextInput.dispatchEvent(new Event('input'));
    adDestinationInput.value='';
    channelInput.value='';
    channelInputError.textContent='';
    selectedChannels = [];
    selectedBots = [];

    selectedSearchKeywords = [];
    selectedSearchDestinationType = null;
    selectedSearchDestination = '';

    renderSelectedChannels();
    renderSelectedBots();
    renderSelectedSearchKeywords();

    showCreateCampaignPage();
});

// نمایش صفحه انتخاب کانال
function showChannelTargetPage() {
    createCampaignPage.classList.add('hidden');
    channelTargetPage.classList.remove('hidden');

    renderSelectedChannels();

    
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
// نمایش صفحه انتخاب ربات
function showBotTargetPage() {
    createCampaignPage.classList.add('hidden');
    channelTargetPage.classList.add('hidden');
    botTargetPage.classList.remove('hidden');

    renderSelectedBots();

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// بازگشت از صفحه انتخاب نوع تبلیغ
campaignBackButton.addEventListener('click', () => {
    createCampaignPage.classList.add('hidden');
    showDashboard();
});

// بازگشت از صفحه کانال
channelBackButton.addEventListener('click', () => {
    channelTargetPage.classList.add('hidden');
    createCampaignPage.classList.remove('hidden');

    window.scrollTo({ top: 0, behavior: 'smooth' });
});
botBackButton.addEventListener('click', () => {
    botTargetPage.classList.add('hidden');
    createCampaignPage.classList.remove('hidden');

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});


// اتصال انتخاب نوع تبلیغ
document.querySelectorAll('[data-campaign-type]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!validateCampaignTitle()) return;

        const campaignType = button.dataset.campaignType;
        if(campaignType==='users' && new TextEncoder().encode(campaignTitleInput.value.trim()).length>128){
            campaignTitleError.textContent='نام کمپین برای تلگرام طولانی است. نام کوتاه‌تری انتخاب کنید.';
            campaignTitleInput.focus();
            return;
        }

        if (['channel','users'].includes(campaignType)) {
    selectedTargetType = campaignType;
    refreshAudience();
    showChannelTargetPage();
    return;
}

if (campaignType === 'bot') {
    selectedTargetType = 'bot';
    showBotTargetPage();
    return;
}

        if (campaignType === 'search') {
            selectedTargetType = 'search';

            createCampaignPage.classList.add('hidden');
            channelTargetPage.classList.add('hidden');
            searchKeywordsPage.classList.remove('hidden');

            selectedSearchKeywords = [];
            selectedSearchDestinationType = null;
selectedSearchDestination = '';

searchDestinationInput.value = '';
searchDestinationError.textContent = '';

document
    .querySelectorAll('[data-search-destination-type]')
    .forEach((item) => {
        item.classList.remove('selected');
    });
            renderSelectedSearchKeywords();

            searchKeywordInput.value = '';
            searchKeywordError.textContent = '';
            continueSearchKeywordsError.textContent = '';

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

            searchKeywordInput.focus();
            return;
        }
    });
});

// اعتبارسنجی آیدی کانال
function normalizeChannelUsername(value) {
    let username = value.trim();

    if (username.startsWith('@')) {
        username = username.substring(1);
    }

    if (!/^[a-zA-Z0-9_]{5,32}$/.test(username)) {
        return null;
    }

    return '@' + username;
}

// نمایش خطا
function showChannelError(message) {
    channelInputError.textContent = message;
}

// افزودن کانال
function addChannel() {
    const normalized = normalizeChannelUsername(channelInput.value);

    channelInputError.textContent = '';

    if (!normalized) {
        showChannelError('آیدی کانال معتبر نیست. حداقل ۵ و حداکثر ۳۲ کاراکتر وارد کنید.');
        return;
    }

    const exists = selectedChannels.some(
        channel => channel.toLowerCase() === normalized.toLowerCase()
    );

    if (exists) {
        showChannelError('این کانال قبلاً اضافه شده است.');
        return;
    }

    if(selectedChannels.length>=100) return showChannelError('حداکثر ۱۰۰ کانال انتخاب کنید.');
    selectedChannels.push(normalized);

    channelInput.value = '';

    renderSelectedChannels();
}

// رسم لیست کانال‌ها
function renderSelectedChannels() {
    selectedChannelsList.innerHTML = '';

    noSelectedChannels.classList.toggle(
        'hidden',
        selectedChannels.length > 0
    );

    selectedChannels.forEach((channel, index) => {
        const item = document.createElement('div');
        item.className = 'target-item';

        const name = document.createElement('strong');
        name.className = 'target-item-name';
        name.textContent = channel;

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'target-remove-btn';
        removeButton.textContent = 'حذف';

        removeButton.addEventListener('click', () => {
            selectedChannels.splice(index, 1);
            renderSelectedChannels();
        });

        item.appendChild(name);
        item.appendChild(removeButton);

        selectedChannelsList.appendChild(item);
    });

    const count = formatMoney(selectedChannels.length);

    selectedChannelsCount.textContent = count + ' کانال';
    channelTargetSummary.textContent =
        'تعداد کانال‌های انتخاب‌شده: ' + count;
}
// افزودن ربات
function addBot() {
    botInputError.textContent = '';

    let value = botInput.value.trim();

    if (value.startsWith('@')) {
        value = value.substring(1);
    }

    if (!/^[a-zA-Z0-9_]{5,32}$/.test(value)) {
        botInputError.textContent =
            'آیدی ربات معتبر نیست. حداقل ۵ و حداکثر ۳۲ کاراکتر وارد کنید.';
        return;
    }

    const normalized = '@' + value;

    const exists = selectedBots.some(
        bot => bot.toLowerCase() === normalized.toLowerCase()
    );

    if (exists) {
        botInputError.textContent = 'این ربات قبلاً اضافه شده است.';
        return;
    }

    selectedBots.push(normalized);

    botInput.value = '';

    renderSelectedBots();
}

// رسم لیست ربات‌ها
function renderSelectedBots() {
    selectedBotsList.innerHTML = '';

    noSelectedBots.classList.toggle(
        'hidden',
        selectedBots.length > 0
    );

    selectedBots.forEach((bot, index) => {
        const item = document.createElement('div');
        item.className = 'target-item';

        const name = document.createElement('strong');
        name.className = 'target-item-name';
        name.textContent = bot;

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'target-remove-btn';
        removeButton.textContent = 'حذف';

        removeButton.addEventListener('click', () => {
            selectedBots.splice(index, 1);
            renderSelectedBots();
        });

        item.appendChild(name);
        item.appendChild(removeButton);

        selectedBotsList.appendChild(item);
    });

    const count = formatMoney(selectedBots.length);

    selectedBotsCount.textContent = count + ' ربات';

    botTargetSummary.textContent =
        'تعداد ربات‌های انتخاب‌شده: ' + count;
}
// دریافت کانال‌های بانک و نمایش دسته‌بندی‌ها

// دریافت کانال‌های بانک
async function loadRecommendedChannels() {
    if (recommendedChannelsLoading) return;

    recommendedChannelsLoading = true;
    channelBankEmpty.textContent = 'در حال دریافت کانال‌ها...';
    channelBankList.innerHTML = '';
    channelBankList.appendChild(channelBankEmpty);

    try {
        const response = await fetch('/api/telegram/mini-app/channels', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                init_data: initData || ''
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'دریافت کانال‌ها ناموفق بود.');
        }

        recommendedChannelsCategories = data.categories || [];
        recommendedChannelsLoaded = true;

        if (recommendedChannelsCategories.length === 0) {
            channelBankEmpty.textContent = 'هنوز کانالی در بانک ثبت نشده است.';
            return;
        }

        selectedBankCategory = recommendedChannelsCategories[0].name;

        renderChannelBankCategories();
        renderChannelBankList();

    } catch (error) {
        console.error('Recommended channels error:', error);
        channelBankEmpty.textContent =
            error.message || 'خطا در دریافت کانال‌ها.';

    } finally {
        recommendedChannelsLoading = false;
    }
}

// نمایش دسته‌بندی‌ها
function renderChannelBankCategories() {
    channelBankCategories.innerHTML = '';

    recommendedChannelsCategories.forEach(category => {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'channel-bank-category';
        button.textContent = category.name;

        if (selectedBankCategory === category.name) {
            button.classList.add('active');
        }

        button.addEventListener('click', () => {
            selectedBankCategory = category.name;
            channelBankSearchInput.value = '';
            renderChannelBankCategories();
            renderChannelBankList();
        });

        channelBankCategories.appendChild(button);
    });
}

// نمایش کانال‌های دسته‌بندی انتخاب‌شده
function renderChannelBankList() {
    channelBankList.innerHTML = '';

    const search = channelBankSearchInput.value.trim().toLowerCase();

    let channels = [];

    if (search) {
        recommendedChannelsCategories.forEach(category => {
            channels.push(...category.channels);
        });

        channels = channels.filter(channel =>
            (channel.title || '').toLowerCase().includes(search) ||
            (channel.username || '').toLowerCase().includes(search)
        );
    } else {
        const category = recommendedChannelsCategories.find(
            item => item.name === selectedBankCategory
        );

        channels = category ? category.channels : [];
    }

    if (channels.length === 0) {
        channelBankEmpty.textContent = search
            ? 'کانالی با این عبارت پیدا نشد.'
            : 'در این دسته‌بندی کانالی وجود ندارد.';

        channelBankList.appendChild(channelBankEmpty);
        updateChannelBankSelectedCount();
        return;
    }

    channels.forEach(channel => {
        const normalized = normalizeChannelUsername(channel.username);

        if (!normalized) return;

        const item = document.createElement('div');
        item.className = 'channel-bank-item';

        const info = document.createElement('div');
        info.className = 'channel-bank-item-info';

        const title = document.createElement('strong');
        title.className = 'channel-bank-item-title';
        title.textContent = channel.title || normalized;

        const username = document.createElement('span');
        username.className = 'channel-bank-item-username';
        username.textContent = normalized;

        const members = document.createElement('small');
        members.className = 'channel-bank-item-members';
        members.textContent = channel.members_count !== null
            ? formatMoney(channel.members_count) + ' عضو'
            : 'تعداد اعضا نامشخص';

        info.appendChild(title);
        info.appendChild(username);
        info.appendChild(members);

        const addButton = document.createElement('button');
        addButton.type = 'button';
        addButton.className = 'channel-bank-add';

        const exists = selectedChannels.some(
            selected => selected.toLowerCase() === normalized.toLowerCase()
        );

        addButton.textContent = exists ? 'انتخاب شده' : 'افزودن';
        addButton.disabled = exists || selectedChannels.length>=100;

        addButton.addEventListener('click', () => {
            const alreadySelected = selectedChannels.some(
                selected => selected.toLowerCase() === normalized.toLowerCase()
            );

            if (alreadySelected || selectedChannels.length>=100) return;

            selectedChannels.push(normalized);
            renderSelectedChannels();
            renderChannelBankList();
        });

        item.appendChild(info);
        item.appendChild(addButton);

        channelBankList.appendChild(item);
    });

    updateChannelBankSelectedCount();
}

// به‌روزرسانی تعداد کانال‌های انتخاب‌شده
function updateChannelBankSelectedCount() {
    channelBankSelectedCount.textContent =
        formatMoney(selectedChannels.length) + ' کانال انتخاب شده';
}

// باز و بسته کردن پنجره بانک کانال‌ها
let previousBodyOverflow = '';

function openChannelBankModal() {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    channelBankModal.classList.add('active');
    channelBankModal.setAttribute('aria-hidden', 'false');

    channelBankSearchInput.value = '';

    updateChannelBankSelectedCount();

    if (!recommendedChannelsLoaded) {
        loadRecommendedChannels();
    } else {
        renderChannelBankCategories();
        renderChannelBankList();
    }
}

function closeChannelBankModal() {
    channelBankModal.classList.remove('active');
    channelBankModal.setAttribute('aria-hidden', 'true');

    document.body.style.overflow = previousBodyOverflow;
}

// باز کردن پنجره
openChannelBankButton.addEventListener('click', openChannelBankModal);

// بستن با دکمه ضربدر
channelBankClose.addEventListener('click', closeChannelBankModal);

// بستن با دکمه تأیید
channelBankDone.addEventListener('click', closeChannelBankModal);

// جست‌وجوی کانال‌ها
channelBankSearchInput.addEventListener('input', () => {
    renderChannelBankList();
});

// بستن با کلیک روی فضای تاریک اطراف پنجره
channelBankModal.addEventListener('click', (event) => {
    if (event.target === channelBankModal) {
        closeChannelBankModal();
    }
});

// بستن با کلید Escape
document.addEventListener('keydown', (event) => {
    if (
        event.key === 'Escape' &&
        channelBankModal.classList.contains('active')
    ) {
        closeChannelBankModal();
    }
});


// رویداد افزودن کانال
addChannelButton.addEventListener('click', addChannel);

channelInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        event.preventDefault();
        addChannel();
    }
});

// ادامه// رویداد افزودن ربات
addBotButton.addEventListener('click', addBot);

botInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        event.preventDefault();
        addBot();
    }
});

// ادامه از هدف‌گذاری ربات به صفحه متن تبلیغ
continueBotButton.addEventListener('click', () => {
    continueBotError.textContent = '';

    if (selectedBots.length === 0) {
        continueBotError.textContent =
            'حداقل یک ربات برای ادامه انتخاب کنید.';
        return;
    }

    showAdContentPage();
});
// ادامه از هدف‌گذاری کانال به صفحه متن تبلیغ
const adContentPage = document.getElementById('adContentPage');
const adContentBackButton = document.getElementById('adContentBackButton');

const adTextInput = document.getElementById('adTextInput');
const adTextCounter = document.getElementById('adTextCounter');
const adTextError = document.getElementById('adTextError');

const adTextOptimizer = window.AdTextOptimizer?.mount({
    textInput: adTextInput,
    initData,
    getTargetType: () => selectedTargetType==='users'?'channel':selectedTargetType,
    formatNumber: formatMoney
});

const adSelectedChannelsCount =
    document.getElementById('adSelectedChannelsCount');

const continueAdContentButton =
    document.getElementById('continueAdContentButton');

const continueAdContentError =
    document.getElementById('continueAdContentError');


// باز کردن صفحه متن تبلیغ
function showAdContentPage() {
    const isBot = selectedTargetType === 'bot';
    document.getElementById(isBot ? 'botDestinationSlot' : 'channelDestinationSlot')
        .appendChild(document.getElementById('adDestinationFields'));
    continueAdContentButton.textContent = isBot ? 'ادامه به پیش‌نمایش' : 'ادامه به تصویر و لینک';
    adDetailsError.textContent = '';
    if (isBot) {
        adImageInput.value = '';
        adImagePreview.removeAttribute('src');
        adImagePreviewBox.classList.add('hidden');
    }
    channelTargetPage.classList.add('hidden');
    botTargetPage.classList.add('hidden');
    searchKeywordsPage.classList.add('hidden');
    adContentPage.classList.remove('hidden');

    const targetLabel = document.getElementById('adSelectedTargetLabel');
    if (selectedTargetType === 'search') {
        targetLabel.textContent = 'عبارت‌های انتخاب‌شده';
        adSelectedChannelsCount.textContent = formatMoney(selectedSearchKeywords.length);
    } else if (selectedTargetType === 'bot') {
        targetLabel.textContent = 'ربات‌های انتخاب‌شده';
        adSelectedChannelsCount.textContent = formatMoney(selectedBots.length);
    } else {
        targetLabel.textContent = 'کانال‌های انتخاب‌شده';
        adSelectedChannelsCount.textContent = formatMoney(selectedChannels.length);
    }

    // Do not open the mobile keyboard automatically. The AI card is visible
    // above the manual editor immediately on entering this step.
    adTextOptimizer?.enter();

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}


// بازگشت به هدف‌گذاری کانال
adContentBackButton.addEventListener('click', () => {
    adTextOptimizer?.leave();
    adContentPage.classList.add('hidden');

    if (selectedTargetType === 'search') {
    searchKeywordsPage.classList.remove('hidden');
} else if (selectedTargetType === 'bot') {
    botTargetPage.classList.remove('hidden');
} else {
    channelTargetPage.classList.remove('hidden');
}

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});

// شمارش کاراکترهای متن تبلیغ
adTextInput.addEventListener('input', () => {
    const length = adTextInput.value.length;

    adTextCounter.textContent =
        formatMoney(length) + ' / ۱۶۰';

    adTextError.textContent = '';
    continueAdContentError.textContent = '';
});


// ادامه از صفحه کانال
continueChannelButton.addEventListener('click', () => {
    continueChannelError.textContent = '';

    if (selectedTargetType==='users' && (!checkedAudience('country_codes').length || !checkedAudience('language_codes').length)) {
        continueChannelError.textContent='حداقل یک کشور و یک زبان انتخاب کنید.';
        return;
    }
    if (selectedChannels.length === 0) {
        continueChannelError.textContent =
            'حداقل یک کانال برای ادامه انتخاب کنید.';
        return;
    }

    showAdContentPage();
});


// ادامه از صفحه متن تبلیغ
// عناصر صفحه تصویر و لینک تبلیغ
const adDetailsPage = document.getElementById('adDetailsPage');
const adDetailsBackButton = document.getElementById('adDetailsBackButton');
const adPreviewPage =
    document.getElementById('adPreviewPage');

const adPreviewBackButton =
    document.getElementById('adPreviewBackButton');
    // صفحه بودجه کمپین
const campaignBudgetPage =
    document.getElementById('campaignBudgetPage');

const campaignBudgetBackButton =
    document.getElementById('campaignBudgetBackButton');

const campaignAvailableBalance =
    document.getElementById('campaignAvailableBalance');

const campaignBudgetInput =
    document.getElementById('campaignBudgetInput');

const campaignBudgetError =
    document.getElementById('campaignBudgetError');

const confirmCampaignBudgetButton =
    document.getElementById('confirmCampaignBudgetButton');

const publishAdButton =
    document.getElementById('publishAdButton');
    let campaignIdForPublishing = null;
    
// پیش‌نمایش اختصاصی تبلیغات جستجو
continueSearchDestinationButton.addEventListener('click', () => {

    searchDestinationError.textContent = '';

    if (selectedSearchKeywords.length === 0) {
        searchDestinationError.textContent =
            'حداقل یک عبارت جستجو وارد کنید.';
        return;
    }

    if (!selectedSearchDestinationType) {
        searchDestinationError.textContent =
            'نوع مقصد را انتخاب کنید.';
        return;
    }

    const normalizedDestination =
        normalizeSearchDestination(searchDestinationInput.value);

    if (!normalizedDestination) {
        searchDestinationError.textContent =
            'آیدی عمومی کانال یا ربات معتبر نیست.';
        return;
    }

    selectedSearchDestination = normalizedDestination;

    // عناصر پیش‌نمایش
    const previewTextSection =
        document.getElementById('previewTextSection');

    const previewTargetsTitle =
        document.getElementById('previewTargetsTitle');

    const previewDestinationSection =
        document.getElementById('previewDestinationSection');

    const previewImageSection =
        document.getElementById('previewImageSection');

    const previewChannels =
        document.getElementById('previewChannels');

    const previewAdImage =
        document.getElementById('previewAdImage');

    // مخفی کردن بخش‌های مخصوص تبلیغات کانال و ربات
    previewTextSection.classList.add('hidden');
    previewImageSection.classList.add('hidden');
    previewDestinationSection.classList.add('hidden');

    previewAdImage.removeAttribute('src');

    // عنوان بخش هدف‌گذاری
    previewTargetsTitle.textContent =
        'عبارت‌های جستجو و مقصد';

    previewChannels.innerHTML = '';
    previewAudience();

    // عنوان عبارت‌های جستجو
    const keywordsTitle = document.createElement('strong');
    keywordsTitle.textContent = 'عبارت‌های جستجو';

    previewChannels.appendChild(keywordsTitle);

    // نمایش کلمات کلیدی
    selectedSearchKeywords.forEach((keyword) => {

        const item = document.createElement('div');

        item.className = 'preview-item';
        item.textContent = '• ' + keyword;

        previewChannels.appendChild(item);
    });

    // عنوان مقصد
    const destinationTitle = document.createElement('strong');

    destinationTitle.textContent = 'مقصد تبلیغ';

    destinationTitle.style.display = 'block';
    destinationTitle.style.marginTop = '15px';

    previewChannels.appendChild(destinationTitle);

    // نمایش نوع و آیدی مقصد
    const destinationItem = document.createElement('div');

    destinationItem.className = 'preview-item';

    destinationItem.textContent =
        (selectedSearchDestinationType === 'channel'
            ? 'کانال: '
            : 'ربات: ') + selectedSearchDestination;

    previewChannels.appendChild(destinationItem);

    // تغییر عنوان دکمه بازگشت
    adPreviewBackButton.textContent =
        '→ بازگشت به انتخاب مقصد';

    // جابه‌جایی صفحات
    searchDestinationPage.classList.add('hidden');
    adPreviewPage.classList.remove('hidden');

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });

});

    
adPreviewBackButton.addEventListener('click', () => {

    adPreviewPage.classList.add('hidden');

    if (selectedTargetType === 'search') {

        searchDestinationPage.classList.remove('hidden');

        adPreviewBackButton.textContent =
            '→ بازگشت';

    } else if (selectedTargetType === 'bot') {
        showAdContentPage();
    } else {

        adDetailsPage.classList.remove('hidden');

    }

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });

});
// رفتن از پیش‌نمایش به صفحه بودجه

publishAdButton.addEventListener('click', async () => {

    adPreviewError.textContent = '';
    campaignBudgetError.textContent = '';

    publishAdButton.disabled = true;
    publishAdButton.textContent = 'در حال ثبت پیش‌نویس...';

    try {
        const formData = new FormData();

       formData.append('init_data', initData || '');
formData.append('title', campaignTitleInput.value.trim());
formData.append('target_type', selectedTargetType);
        appendAudience(formData);

// هدف‌گذاری کمپین
if (selectedTargetType === 'search') {

    // عبارت‌های جستجو
    selectedSearchKeywords.forEach((keyword) => {
        formData.append('keywords[]', keyword);
    });

    // نوع مقصد جستجو
    formData.append(
        'destination_type',
        selectedSearchDestinationType
    );

    // کانال یا ربات مقصد
    formData.append(
        'targets[]',
        selectedSearchDestination
    );

} else {

    // متن و لینک تبلیغ عادی
    formData.append('ad_text', adTextInput.value.trim());

    formData.append(
        'destination_url',
        adDestinationInput.value.trim()
    );

    // کانال / ربات عادی
    // کانال / ربات عادی
const selectedTargets =
    selectedTargetType === 'bot'
        ? selectedBots
        : selectedChannels;

selectedTargets.forEach((target) => {
    formData.append('targets[]', target);
});

    // تصویر تبلیغ عادی
    if (supportsPhoto() && adImageInput.files[0]) {
        formData.append('image', adImageInput.files[0]);
    }
}

        let endpoint =
            '/api/telegram/mini-app/campaigns';

        if (editingCampaignId !== null) {
            formData.append(
                'campaign_id',
                editingCampaignId
            );

            endpoint =
                '/api/telegram/mini-app/campaigns/update';
        }

        const response = await fetch(endpoint, {
            method: 'POST',
            headers:{Accept:'application/json'},
            body: formData
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'ثبت پیش‌نویس ناموفق بود.'
            );
        }

        campaignIdForPublishing =
            result.campaign.id;
        editingCampaignId = campaignIdForPublishing;

        campaignBudgetInput.value = '';

        campaignAvailableBalance.textContent =
            formatMoney(availableWalletBalance);

        adPreviewPage.classList.add('hidden');
        campaignBudgetPage.classList.remove('hidden');

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });

    } catch (error) {

        adPreviewError.textContent =
            error.message || 'خطا در ثبت پیش‌نویس';

    } finally {

        publishAdButton.disabled = false;
        publishAdButton.textContent =
            'ادامه برای انتشار';

    }

});




// بازگشت از صفحه بودجه به پیش‌نمایش
campaignBudgetBackButton.addEventListener('click', () => {

    campaignBudgetPage.classList.add('hidden');
    adPreviewPage.classList.remove('hidden');

    campaignBudgetError.textContent = '';

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });

});


const adImageInput = document.getElementById('adImageInput');


// تأیید بودجه و ثبت کمپین
confirmCampaignBudgetButton.addEventListener('click', async () => {

    campaignBudgetError.textContent = '';

    const budget =
        Number(campaignBudgetInput.value);

    if (confirmCampaignBudgetButton.disabled) return;
        confirmCampaignBudgetButton.disabled = true;
        const previousMinimum = minimumToman;
        try { await refreshPrice(); } finally { confirmCampaignBudgetButton.disabled = false; }
        if (previousMinimum !== minimumToman) {
            campaignBudgetError.textContent = "تعرفه تغییر کرد. مبلغ جدید را بررسی و دوباره تأیید کنید.";
            return;
        }
        if (!Number.isSafeInteger(budget) || budget < minimumToman) {
        campaignBudgetError.textContent =
            'حداقل بودجه کمپین ' + formatMoney(minimumToman) + ' تومان است.';
        return;
    }

    if (!campaignIdForPublishing) {
        campaignBudgetError.textContent =
            'شناسه کمپین معتبر نیست. دوباره از پیش‌نمایش اقدام کنید.';
        return;
    }

    if (budget > availableWalletBalance) {
        campaignBudgetError.textContent =
            'موجودی قابل استفاده کیف پول کافی نیست.';
        return;
    }

    confirmCampaignBudgetButton.disabled = true;
    confirmCampaignBudgetButton.textContent =
        'در حال ثبت کمپین...';

    try {

        const response = await fetch(
            '/api/telegram/mini-app/campaigns/publish',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    init_data: initData || '',
                    campaign_id: campaignIdForPublishing,
                    budget: budget
                })
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            applyMinimum(result.minimum_amount);
            throw new Error(
                result.message || 'ثبت کمپین ناموفق بود.'
            );
        }

        // به‌روزرسانی اطلاعات کیف پول از سرور
        campaignIdForPublishing = null;
        editingCampaignId = null;

        campaignBudgetPage.classList.add('hidden');

        await authenticate();

        tg.showAlert(
            result.message ||
                'کمپین با موفقیت ثبت و برای بررسی ارسال شد.',
            () => {
                showDashboard();
            }
        );

    } catch (error) {

        campaignBudgetError.textContent =
            error.message || 'خطا در ثبت کمپین';

    } finally {

        confirmCampaignBudgetButton.disabled = false;
        confirmCampaignBudgetButton.textContent =
            'تأیید بودجه و ثبت کمپین';

    }

});
const adImagePreviewBox = document.getElementById('adImagePreviewBox');
const adImagePreview = document.getElementById('adImagePreview');
const removeAdImageButton = document.getElementById('removeAdImageButton');

const adDestinationInput =
    document.getElementById('adDestinationInput');

// const adButtonText =
//     document.getElementById('adButtonText');

const adDetailsError =
    document.getElementById('adDetailsError');

const continueAdDetailsButton =
    document.getElementById('continueAdDetailsButton');


// ادامه از صفحه متن تبلیغ
continueAdContentButton.addEventListener('click', () => {

    continueAdContentError.textContent = '';
    adTextError.textContent = '';

    const text = adTextInput.value.trim();

    if (!text) {
        adTextError.textContent =
            'متن تبلیغ را وارد کنید.';
        return;
    }

    if (text.length > 160) {
        adTextError.textContent =
            'متن تبلیغ نمی‌تواند بیشتر از ۱۶۰ کاراکتر باشد.';
        return;
    }



    if (selectedTargetType === 'bot') {
        showAdDetailsPreview();
        return;
    }
    // رفتن به صفحه تصویر و لینک
    adTextOptimizer?.leave();
    adContentPage.classList.add('hidden');
    adDetailsPage.classList.remove('hidden');

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});


// بازگشت به صفحه متن تبلیغ
adDetailsBackButton.addEventListener('click', () => {

    adDetailsPage.classList.add('hidden');
    adContentPage.classList.remove('hidden');
    adTextOptimizer?.enter();

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});


// پیش‌نمایش تصویر
adImageInput.addEventListener('change', () => {

    adDetailsError.textContent = '';

    const file = adImageInput.files[0];

    if (!file) {
        adImagePreviewBox.classList.add('hidden');
        adImagePreview.removeAttribute('src');
        return;
    }

    if (selectedTargetType==='users' && (!['image/jpeg','image/png'].includes(file.type) || file.size>5242880)){
        adDetailsError.textContent='تصویر JPEG یا PNG تا ۵ مگابایت انتخاب کنید.';
        adImageInput.value='';
        return;
    }
    if (!file.type.startsWith('image/')) {
        adDetailsError.textContent =
            'فایل انتخاب‌شده باید تصویر باشد.';

        adImageInput.value = '';
        adImagePreviewBox.classList.add('hidden');

        return;
    }

    const reader = new FileReader();

    reader.onload = (event) => {
        if (!supportsPhoto() || adImageInput.files[0] !== file) return;
        adImagePreview.src = event.target.result;
        adImagePreviewBox.classList.remove('hidden');
    };

    reader.readAsDataURL(file);
});


// حذف تصویر
removeAdImageButton.addEventListener('click', () => {
    removeSavedPhoto=true;

    adImageInput.value = '';
    adImagePreview.removeAttribute('src');
    adImagePreviewBox.classList.add('hidden');
});


// ادامه و رفتن به پیش‌نمایش
continueAdDetailsButton.addEventListener('click', showAdDetailsPreview);

function showAdDetailsPreview() {

    adDetailsError.textContent = '';
    

    const destination = adDestinationInput.value.trim();

    if (!destination) {
        adDetailsError.textContent =
            'لینک مقصد تبلیغ را وارد کنید.';
        return;
    }

      const isTelegramUsername = /^@[a-zA-Z0-9_]{5,32}$/.test(destination);

      const isValidUrl = (() => {
          try {
              const url = new URL(destination);

              return (
                  (url.protocol === 'http:' || url.protocol === 'https:') &&
                  !!url.hostname &&
                  url.hostname.includes('.')
              );
          } catch (error) {
              return false;
          }
      })();

      if (!isTelegramUsername && !isValidUrl) {
          adDetailsError.textContent =
              'آیدی تلگرام مثل @mychannel یا لینک معتبر با https:// وارد کنید.';
          return;
      }


    // اعتبارسنجی مقصد اختصاصی تبلیغات جستجو

    // عناصر پیش‌نمایش
    const previewAdText =
        document.getElementById('previewAdText');

    const previewChannels =
        document.getElementById('previewChannels');

    const previewDestination =
        document.getElementById('previewDestination');

    const previewImageSection =
        document.getElementById('previewImageSection');

    const previewAdImage =
        document.getElementById('previewAdImage');


    // متن تبلیغ
    previewAdText.textContent =
        adTextInput.value.trim();


    // اطلاعات هدف‌گذاری
    previewChannels.innerHTML = '';
    previewAudience();

    if (selectedTargetType === 'search') {

        const keywordsTitle =
            document.createElement('div');

        keywordsTitle.textContent =
            'عبارت‌های جستجو';

        keywordsTitle.style.fontWeight = '600';
        keywordsTitle.style.marginBottom = '8px';

        previewChannels.appendChild(keywordsTitle);

        selectedSearchKeywords.forEach((keyword) => {

            const item =
                document.createElement('div');

            item.textContent = `• ${keyword}`;
            item.style.marginBottom = '6px';

            previewChannels.appendChild(item);
        });


        const destinationTitle =
            document.createElement('div');

        destinationTitle.textContent =
            'مقصد تبلیغ';

        destinationTitle.style.fontWeight = '600';
        destinationTitle.style.marginTop = '14px';
        destinationTitle.style.marginBottom = '8px';

        previewChannels.appendChild(destinationTitle);


        const destinationItem =
            document.createElement('div');

        destinationItem.textContent =
            `${selectedSearchDestinationType === 'channel' ? 'کانال' : 'ربات'}: ${selectedSearchDestination}`;

        destinationItem.style.marginBottom = '6px';

        previewChannels.appendChild(destinationItem);

    } else {

        const isBot = selectedTargetType === 'bot';
        const targets = isBot ? selectedBots : selectedChannels;
        document.getElementById('previewTargetsTitle').textContent =
            isBot ? 'ربات‌های هدف' : selectedTargetType==='users' ? 'مخاطبان کانال‌ها' : 'کانال‌های هدف';
        document.getElementById('previewTextSection').classList.remove('hidden');
        document.getElementById('previewDestinationSection').classList.remove('hidden');

        targets.forEach((target) => {

            const item =
                document.createElement('div');

            item.textContent = target;
            item.style.marginBottom = '6px';

            previewChannels.appendChild(item);
        });
    }


    // لینک مقصد تبلیغ
    previewDestination.textContent =
        destination;


    // تصویر
    const imageFile = supportsPhoto() ? adImageInput.files[0] : null;

    if (imageFile) {

        const reader = new FileReader();

        reader.onload = (event) => {

            if (!supportsPhoto() || adImageInput.files[0] !== imageFile) return;
            previewAdImage.src =
                event.target.result;

            previewImageSection.classList.remove('hidden');
        };

        reader.readAsDataURL(imageFile);

    } else {

        if(supportsPhoto() && !adImagePreviewBox.classList.contains('hidden') && adImagePreview.getAttribute('src')){
            previewAdImage.src=adImagePreview.src;
            previewImageSection.classList.remove('hidden');
        } else {
            previewAdImage.removeAttribute('src');
            previewImageSection.classList.add('hidden');
        }

    }


    if (selectedTargetType === 'bot') {
        adTextOptimizer?.leave();
        adContentPage.classList.add('hidden');
    }
    // رفتن به صفحه پیش‌نمایش
    adDetailsPage.classList.add('hidden');

    adPreviewPage.classList.remove('hidden');

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });

}
// ذخیره پیش‌نویس تبلیغ
const saveAdDraftButton =
    document.getElementById('saveAdDraftButton');

const adPreviewError =
    document.getElementById('adPreviewError');



saveAdDraftButton.addEventListener('click', async () => {

    adPreviewError.textContent = '';

    saveAdDraftButton.disabled = true;
    saveAdDraftButton.textContent = 'در حال ذخیره...';

    try {

        const formData = new FormData();

        formData.append('init_data', initData || '');
        formData.append('target_type', selectedTargetType);
        appendAudience(formData);

        formData.append(
            'title',
            campaignTitleInput.value.trim()
        );

        // اطلاعات اختصاصی تبلیغات جستجو
        if (selectedTargetType === 'search') {

            selectedSearchKeywords.forEach((keyword) => {
                formData.append('keywords[]', keyword);
            });

            formData.append(
                'destination_type',
                selectedSearchDestinationType
            );

            formData.append(
                'targets[]',
                selectedSearchDestination
            );

        } else {

            // اطلاعات تبلیغات کانال و ربات
            formData.append(
                'ad_text',
                adTextInput.value.trim()
            );

            formData.append(
                'destination_url',
                adDestinationInput.value.trim()
            );

            const selectedTargets =
    selectedTargetType === 'bot'
        ? selectedBots
        : selectedChannels;

selectedTargets.forEach((target) => {
    formData.append('targets[]', target);
});
            // تصویر فقط برای Channel و Bot
            if (supportsPhoto() && adImageInput.files[0]) {
                formData.append(
                    'image',
                    adImageInput.files[0]
                );
            }
        }

        let endpoint =
            '/api/telegram/mini-app/campaigns';

        if (editingCampaignId !== null) {

            formData.append(
                'campaign_id',
                editingCampaignId
            );

            endpoint =
                '/api/telegram/mini-app/campaigns/update';
        }

        const response = await fetch(endpoint, {
            method: 'POST',
            headers:{Accept:'application/json'},
            body: formData
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message ||
                'ذخیره پیش‌نویس ناموفق بود.'
            );
        }

        editingCampaignId = null;
        campaignIdForPublishing = null;

        tg.showAlert(
            'پیش‌نویس تبلیغ با موفقیت ذخیره شد.',
            () => {
                adPreviewPage.classList.add('hidden');
                showDashboard();
            }
        );

    } catch (error) {

        adPreviewError.textContent =
            error.message ||
            'خطا در ذخیره تبلیغ';

    } finally {

        saveAdDraftButton.disabled = false;
        saveAdDraftButton.textContent =
            'ذخیره پیش‌نویس';
    }

});

// باز کردن و ویرایش پیش‌نویس کمپین
async function openDraftCampaign(campaignId) {

    campaignListError.textContent = '';

    try {

        const response = await fetch(
            '/api/telegram/mini-app/campaigns/show',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    init_data: initData || '',
                    campaign_id: campaignId
                })
            }
        );

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message ||
                'دریافت اطلاعات پیش‌نویس ناموفق بود.'
            );
        }

        const campaign = data.campaign;

        editingCampaignId = campaign.id;
        campaignIdForPublishing = null;

        selectedTargetType =
            campaign.target_type || 'channel';
        removeSavedPhoto=false;
        loadAudience(campaign.audience);


        // اطلاعات عنوان کمپین
        campaignTitle =
            campaign.title || '';

        campaignTitleInput.value =
            campaignTitle;

        campaignTitleError.textContent = '';


        // ریست اطلاعات هدف‌گذاری
        selectedChannels = [];
        selectedBots = [];

        selectedSearchKeywords = [];

        selectedSearchDestinationType = null;

        selectedSearchDestination = '';


        // هدف‌گذاری کمپین
        if (selectedTargetType === 'search') {

            // عبارت‌های جستجو
            selectedSearchKeywords =
                Array.isArray(campaign.keywords)
                    ? [...campaign.keywords]
                    : [];

            // مقصد Search
            selectedSearchDestinationType =
                campaign.destination_type || null;

            selectedSearchDestination =
                Array.isArray(campaign.targets) &&
                campaign.targets.length > 0
                    ? campaign.targets[0]
                    : '';

            renderSelectedSearchKeywords();

            searchKeywordInput.value = '';
            searchKeywordError.textContent = '';
            continueSearchKeywordsError.textContent = '';

            searchDestinationInput.value =
                selectedSearchDestination;

            searchDestinationError.textContent = '';

            // انتخاب بصری نوع مقصد
            document
                .querySelectorAll('[data-search-destination-type]')
                .forEach((button) => {

                    button.classList.remove('selected');

                    if (
                        button.dataset.searchDestinationType ===
                        selectedSearchDestinationType
                    ) {
                        button.classList.add('selected');
                    }

                });

        } else if (selectedTargetType === 'bot') {

    // ربات‌های عادی
    selectedBots =
        Array.isArray(campaign.targets)
            ? [...campaign.targets]
            : [];

    botInput.value = '';
    botInputError.textContent = '';
    continueBotError.textContent = '';

    renderSelectedBots();

} else {

    // کانال‌های عادی
    selectedChannels =
        Array.isArray(campaign.targets)
            ? [...campaign.targets]
            : [];

    channelInput.value = '';
    channelInputError.textContent = '';
    continueChannelError.textContent = '';

    renderSelectedChannels();
}


        // متن تبلیغ
        adTextInput.value =
            campaign.ad_text || '';

        adTextCounter.textContent =
            formatMoney(adTextInput.value.length) +
            ' / ۱۶۰';

        adTextError.textContent = '';
        continueAdContentError.textContent = '';


        // لینک مقصد
        adDestinationInput.value =
            campaign.destination_url || '';

        adDetailsError.textContent = '';
        adPreviewError.textContent = '';
        campaignBudgetError.textContent = '';


        // تصویر قبلی کمپین
        adImageInput.value = '';

        if (supportsPhoto() && campaign.image_url) {

            adImagePreview.src =
                campaign.image_url;

            adImagePreviewBox.classList.remove('hidden');

        } else {

            adImagePreview.removeAttribute('src');

            adImagePreviewBox.classList.add('hidden');

        }


        // بستن صفحات دیگر
        dashboard.classList.add('hidden');
        depositPage.classList.add('hidden');
        transactionsPage?.classList.add('hidden');
        campaignListPage.classList.add('hidden');
        createCampaignPage.classList.add('hidden');
        searchKeywordsPage.classList.add('hidden');
        searchDestinationPage.classList.add('hidden');
        channelTargetPage.classList.add('hidden');
        botTargetPage.classList.add('hidden');
        adContentPage.classList.add('hidden');
        adDetailsPage.classList.add('hidden');
        adPreviewPage.classList.add('hidden');
        campaignBudgetPage.classList.add('hidden');


        // تعیین صفحه شروع ویرایش
        if (selectedTargetType === 'search') {

            searchKeywordsPage.classList.remove('hidden');

            renderSelectedSearchKeywords();

            searchKeywordInput.focus();

        } else if (selectedTargetType === 'bot') {

    botTargetPage.classList.remove('hidden');

} else {

    channelTargetPage.classList.remove('hidden');

}

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });

    } catch (error) {

        campaignListError.textContent =
            error.message ||
            'خطا در دریافت پیش‌نویس';

    }
}
// نمایش اولیه
renderSelectedChannels();


    // شروع برنامه
    authenticate();

</script>


</body>
</html>
