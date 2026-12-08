<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('lottery_clock', function (Blueprint $table) {
            $table->decimal('bonus_percentage', 5, 2)->default(0);
            $table->boolean('bonus_enabled')->default(false);
        });
        Schema::create('draw_bet_bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('lottery_id')->constrained()->cascadeOnDelete();
            $table->decimal('percentage', 5, 2);
            $table->unsignedInteger('amount');
            $table->foreignId('wallet_history_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('draw_bet_bonuses');
        Schema::table('lottery_clock', function (Blueprint $table) {
            $table->dropColumn(['bonus_percentage', 'bonus_enabled']);
        });
    }
};
