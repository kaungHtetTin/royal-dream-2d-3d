<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Lottery;
use App\Models\LotteryType;
use App\Models\LotteryClock;
use App\Models\Voucher;
use App\Models\Number;
use App\Models\HotNumber;
use Illuminate\Support\Facades\DB;

class ReleaseController extends Controller
{
    public function manualRelease($type){
        if($type == "2d"){
            $lottery_clocks = LotteryClock::where('lottery_type_id',2)->get();
            return view('admin.release-2d',[
                'page_name' => 'Release 2D',
                'lottery_clocks'=>$lottery_clocks,
            ]);
        }else{
            return view('admin.release-3d',[
                'page_name' => 'Release 3D',
            ]);
        }
    }
    
    public function release2D(Request $req){
        $req->validate([
            'lottery_type_id' => 'required',
            'clock_id' => 'required',
            'lottery_number' => 'required|numeric',
        ]);

        $lottery_type_id = $req->lottery_type_id;
        $clock_id = $req->clock_id;
        $win_num =  $req->lottery_number;

        if ((int) $lottery_type_id === 2
            && in_array((int) $clock_id, \App\Services\LotteryHistory::hiddenClockIds(), true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'clock_id' => 'This Thai 2D draw is disabled.',
            ]);
        }


        DB::transaction(function () use ($lottery_type_id, $clock_id, $win_num) {
            LotteryType::whereKey($lottery_type_id)->lockForUpdate()->firstOrFail();
            $date = now('Asia/Yangon')->toDateString();
            if (Lottery::where('lottery_type_id', $lottery_type_id)->where('clock_id', $clock_id)
                ->whereDate('created_at', $date)->exists()) {
                return;
            }
            $lottery = new Lottery();
            $lottery->lottery_type_id = $lottery_type_id;
            $lottery->clock_id = $clock_id;
            $lottery->number = $win_num;
            $lottery->save();

            $vouchers = Voucher::whereDate('created_at', $date)
                ->where('lottery_type_id', $lottery_type_id)->where('clock_id', $clock_id);
            app(\App\Services\DrawBetBonus::class)->apply($lottery, clone $vouchers);
            (clone $vouchers)->where('number', $win_num)->update(['win' => 1]);
            (clone $vouchers)->where('number', '!=', $win_num)->update(['win' => 0, 'verified' => 1]);

            Number::where('clock_id', $clock_id)->where('lottery_type_id', $lottery_type_id)->update(['demand' => 0, 'disable' => 0]);
            HotNumber::where('clock_id', $clock_id)->where('lottery_type_id', $lottery_type_id)->delete();
        });

        return redirect()->route('admin.index');
    }

    public function release3D(Request $req){
        $req->validate([
            'lottery_number' => ['required', 'regex:/\A[0-9]{3}\z/']
        ]);

        $lottery_type_id = 3;
        $clock_id = 5;
        $win_num = $req->lottery_number;

        DB::transaction(function () use ($win_num, $lottery_type_id, $clock_id) {
            LotteryType::whereKey(3)->lockForUpdate()->firstOrFail();
            if (Lottery::where('lottery_type_id', 3)->where('clock_id', 5)
                ->whereDate('created_at', now('Asia/Yangon')->toDateString())->exists()) {
                return;
            }
            $lottery = new Lottery();
            $lottery->lottery_type_id = 3;
            $lottery->clock_id = 5;
            $lottery->number = $win_num;
            $lottery->save();

            $vouchers = Voucher::where('lottery_type_id', 3)->where('clock_id', 5)
                ->whereDate('created_at', now('Asia/Yangon')->toDateString())
                ->where('verified', 0)->where('win', 0);
            app(\App\Services\DrawBetBonus::class)->apply($lottery, clone $vouchers);
            app(\App\Services\ThreeDWinRules::class)->apply($vouchers, $win_num);
            Number::where('clock_id', $clock_id)->where('lottery_type_id', $lottery_type_id)->update(['demand' => 0, 'disable' => 0]);
        });
        return redirect()->route('admin.index');
    }
}
