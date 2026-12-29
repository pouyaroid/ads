<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TelegramBotController;
use App\Http\Controllers\TelegramMiniAppController;
use App\Http\Controllers\DepositRequestController;
use App\Http\Controllers\AdCampaignController;
use App\Http\Controllers\AdTextOptimizerController;

Route::get('/telegram/mini-app/pricing', [TelegramMiniAppController::class, 'pricing']);

// AI ad text optimizer (separate from campaign registration)
Route::post('/telegram/mini-app/ai-optimizer/status', [AdTextOptimizerController::class, 'status']);
Route::post('/telegram/mini-app/ai-optimizer', [AdTextOptimizerController::class, 'optimize']);


// Telegram Bot Webhook
Route::post('/telegram/webhook', [
    TelegramBotController::class,
    'webhook'
]);

// Telegram Mini App Authentication
Route::post('/telegram/mini-app/auth', [
    TelegramMiniAppController::class,
    'authenticate'
]);

// Telegram Mini App Wallet Transactions
Route::post('/telegram/mini-app/transactions', [
    TelegramMiniAppController::class,
    'transactions'
]);

// Telegram Mini App Campaign List
Route::post('/telegram/mini-app/campaigns/list', [
    TelegramMiniAppController::class,
    'campaigns'
]);
// Telegram Mini App Channel Bank
Route::post('/telegram/mini-app/channels', [
    TelegramMiniAppController::class,
    'channels'
]);
// Telegram Mini App Stories
Route::post('/telegram/mini-app/stories', [
    \App\Http\Controllers\StoryController::class,
    'index'
]);

// Telegram Mini App Deposit
Route::post('/telegram/mini-app/deposit', [
    DepositRequestController::class,
    'store'
]);

// Save Ad Campaign Draft
Route::post('/telegram/mini-app/campaigns', [
    AdCampaignController::class,
    'store'
]);
Route::post('/telegram/mini-app/campaigns/publish', [
    AdCampaignController::class,
    'publish'
]);

// Get Ad Campaign Draft
Route::post('/telegram/mini-app/campaigns/show', [
    AdCampaignController::class,
    'show'
]);

// Update Ad Campaign Draft
Route::post('/telegram/mini-app/campaigns/update', [
    AdCampaignController::class,
    'update'
]);

Route::post('/admin-desk/{action}', \App\Http\Controllers\AdminDeskController::class)
    ->middleware('throttle:100,1')->name('admin.desk.data');

Route::post('/telegram/mini-app/checkout/{action}', \App\Http\Controllers\CheckoutController::class)
    ->whereIn('action',['open','resume','cancel','prompt'])->middleware('throttle:30,1');
