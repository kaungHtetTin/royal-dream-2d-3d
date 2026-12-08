<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LotteryType;
use App\Models\LotteryClock;
use App\Models\Clock;

class LotteryTypeController extends Controller
{
    public function index(){

        $lotteries = LotteryClock::where('lottery_type_id','>',1)->get();

        return view('admin.lottery-types',[
            'page_name' => 'Lottery Setting',
            'lotteries' => $lotteries,
        ]);
    }

    public function edit($id){
        $lottery_clock = LotteryClock::find($id);
        $lottery_type = LotteryType::find($lottery_clock->lottery_type_id);
        $clock = Clock::find($lottery_clock->clock_id);

        return view('admin.lottery-types-edit',[
            'page_name'=>'Lottery Setting',
            'lottery_type' => $lottery_type,
            'clock'=>$clock,
            'lottery_clock'=>$lottery_clock,
        ]);
    }

    public function update(Request $req, $id){
        $lottery_clock = LotteryClock::find($id);
        $lottery_type = LotteryType::find($lottery_clock->lottery_type_id);
     
        $req->validate([
            'multiplication'=>'required',
            'close_before'=>'required',
            'bonus_percentage' => 'required|numeric|between:0,100|regex:/^\d+(\.\d{1,2})?$/',
            'bonus_enabled' => 'required|boolean',
            'bonus_multiplication' => $lottery_type->id == 3 ? 'required|integer|min:1|max:2147483647' : 'nullable',
        ]);

        $lottery_type->coefficient = $req->multiplication;
        if ($lottery_type->id == 3) {
            $lottery_type->bonus_coefficient = $req->bonus_multiplication;
        }
        $lottery_type->save();

        $lottery_clock->bonus_percentage = $req->bonus_percentage;
        $lottery_clock->bonus_enabled = $req->boolean('bonus_enabled');
        $lottery_clock->close_before = $req->close_before;
        $lottery_clock->save();

        return back()->with('msg','The lottery was successfully updated');
    }

    public function changeStatus(Request $req, $id){
        $lottery_type = LotteryType::find($id);
        $req->validate([
            'open'=>'required',
        ]);

        $lottery_type->open = $req->open;
        $lottery_type->save();

        return back()->with('msg','The lottery was successfully updated');

    }
    public function releaseAuto($id){
        $lottery_type = LotteryType::find($id);
        $lottery_type->release_mode = 1;
        $lottery_type->save();
        return back()->with('msg','The lottery release mode was successfully updated');
    }

    public function releaseManual($id){
        $lottery_type = LotteryType::find($id);
        $lottery_type->release_mode = 0;
        $lottery_type->save();
        return back()->with('msg','The lottery release mode was successfully updated');
    }
}
