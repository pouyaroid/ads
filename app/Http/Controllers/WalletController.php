<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    /**
     * نمایش کیف پول کاربر
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $wallet = Wallet::firstOrCreate(
            ['telegram_user_id' => $user->id],
            [
                'balance' => 0,
                'reserved_balance' => 0,
            ]
        );

        return response()->json([
            'success' => true,
            'wallet' => [
                'balance' => $wallet->balance,
                'reserved_balance' => $wallet->reserved_balance,
                'available_balance' => $wallet->balance,
            ],
        ]);
    }
}
