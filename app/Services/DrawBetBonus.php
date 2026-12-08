<?php

namespace App\Services;

use App\Models\Lottery;
use App\Models\LotteryClock;
use App\Models\User;
use App\Models\WalletHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DrawBetBonus
{
    // Call inside the release transaction, before changing voucher settlement flags.
    public function apply(Lottery $draw, Builder $vouchers): void
    {
        $schedule = LotteryClock::where('lottery_type_id', $draw->lottery_type_id)
            ->where('clock_id', $draw->clock_id)->lockForUpdate()->first();
        $basisPoints = $schedule && $schedule->bonus_enabled
            ? (int) round((float) $schedule->bonus_percentage * 100) : 0;

        foreach ((clone $vouchers)->orderBy('id')->lockForUpdate()->get() as $voucher) {
            if (DB::table('draw_bet_bonuses')->where('voucher_id', $voucher->id)->exists()) {
                continue;
            }
            $amount = intdiv((int) $voucher->amount * $basisPoints, 10000);
            $historyId = null;
            if ($amount > 0) {
                $user = User::whereKey($voucher->user_id)->lockForUpdate()->firstOrFail();
                $user->increment('balance', $amount);
                $history = new WalletHistory();
                $history->user_id = $user->id;
                $history->title = 'Draw bet bonus '.$schedule->bonus_percentage.'% (draw #'.$draw->id.', bet #'.$voucher->id.')';
                $history->amount = $amount;
                $history->income = 1;
                $history->save();
                $historyId = $history->id;
            }
            // Record disabled/zero bonuses too: enabling later must not pay old draws.
            DB::table('draw_bet_bonuses')->insert([
                'voucher_id' => $voucher->id, 'lottery_id' => $draw->id,
                'percentage' => $basisPoints / 100, 'amount' => $amount,
                'wallet_history_id' => $historyId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
