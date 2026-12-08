<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DrawBetBonusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'cache.default' => 'array']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $now = CarbonImmutable::parse('2026-12-16 16:30:00', 'Asia/Yangon');
        CarbonImmutable::setTestNow($now);
        Carbon::setTestNow($now);
        $this->actingAs(User::forceCreate(['id' => 1, 'name' => 'Admin', 'email' => 'admin@bonus.test',
            'password' => 'unused', 'phone' => '091', 'admin' => 1]));
        User::forceCreate(['id' => 10, 'name' => 'Player', 'email' => 'player@bonus.test',
            'password' => 'unused', 'phone' => '092', 'balance' => 1000]);
        foreach ([2, 3] as $type) {
            DB::table('lottery_types')->insert(['id' => $type, 'type' => $type.'D', 'release_mode' => 1]);
        }
        foreach ([2, 4, 5] as $clock) {
            DB::table('clocks')->insert(['id' => $clock, 'hour' => 4, 'minute' => 30, 'morning' => 0]);
            DB::table('lottery_clock')->insert(['id' => $clock, 'lottery_type_id' => $clock === 5 ? 3 : 2,
                'clock_id' => $clock, 'bonus_percentage' => 5, 'bonus_enabled' => 1]);
        }
        Http::preventStrayRequests();
        Http::fake([
            'api.thaistock2d.com/live' => Http::response(['result' => [
                ['open_time' => '16:30:00', 'twod' => '07', 'stock_date' => '2026-12-16', 'history_id' => '123'],
            ]]),
            'www.calamuseducation.com/api-3d.php' => Http::response(['number' => '007']),
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function bet(int $type, string $number, int $amount, array $extra = []): int
    {
        return DB::table('vouchers')->insertGetId(array_replace([
            'user_id' => 10, 'lottery_type_id' => $type, 'clock_id' => $type === 3 ? 5 : 4,
            'number' => $number, 'amount' => $amount, 'created_at' => '2026-12-16 00:00:00',
        ], $extra));
    }

    private function release(int $type, bool $automatic): void
    {
        if ($automatic) {
            $this->artisan($type === 3 ? 'command:runtaskfor3d' : 'command:runat430pm')->assertExitCode(0);
        } else {
            $this->post('/admin/release-'.$type.'d', ['lottery_type_id' => $type,
                'clock_id' => 4, 'lottery_number' => $type === 3 ? '007' : '07'])->assertRedirect();
        }
    }

    public static function releases(): array
    {
        return [[2, false], [2, true], [3, false], [3, true]];
    }

    /** @dataProvider releases */
    public function test_winners_and_losers_receive_bonus_once_for_only_the_released_draw(int $type, bool $automatic): void
    {
        $winner = $this->bet($type, $type === 3 ? '007' : '07', 10000);
        $loser = $this->bet($type, $type === 3 ? '999' : '99', 101);
        $this->bet($type, '99', 10000, ['created_at' => '2026-12-15 00:00:00']);
        $this->bet($type, '99', 10000, ['created_at' => '2027-01-01 00:00:00']);
        $this->bet(2, '99', 10000, ['clock_id' => 2]);
        $this->release($type, $automatic);
        $this->assertDatabaseHas('users', ['id' => 10, 'balance' => 1505]);
        $this->assertDatabaseHas('draw_bet_bonuses', ['voucher_id' => $winner, 'amount' => 500, 'percentage' => 5]);
        $this->assertDatabaseHas('draw_bet_bonuses', ['voucher_id' => $loser, 'amount' => 5]);
        $this->assertDatabaseCount('draw_bet_bonuses', 2);
        $this->assertDatabaseCount('wallet_histories', 2);
        $this->assertDatabaseHas('vouchers', ['id' => $winner, 'win' => 1, 'verified' => 0, 'win_amount' => 0]);
        $this->assertDatabaseHas('vouchers', ['id' => $loser, 'win' => 0, 'verified' => 1]);
        DB::table('lottery_clock')->update(['bonus_percentage' => 20]);
        $this->release($type, ! $automatic);
        $this->release($type, $automatic);
        $this->assertDatabaseHas('users', ['id' => 10, 'balance' => 1505]);
        $this->assertDatabaseCount('wallet_histories', 2);
        $this->assertDatabaseCount('lotteries', 1);
    }

    /** @dataProvider releases */
    public function test_disabled_draws_do_not_receive_bonus_when_enabled_after_release(int $type, bool $automatic): void
    {
        DB::table('lottery_clock')->update(['bonus_enabled' => 0]);
        $bet = $this->bet($type, $type === 3 ? '007' : '07', 10000);
        $this->release($type, $automatic);
        $this->assertDatabaseHas('draw_bet_bonuses', ['voucher_id' => $bet, 'amount' => 0, 'percentage' => 0]);
        DB::table('lottery_clock')->update(['bonus_enabled' => 1]);
        $this->release($type, ! $automatic);
        $this->assertDatabaseHas('users', ['id' => 10, 'balance' => 1000]);
        $this->assertDatabaseCount('wallet_histories', 0);
    }

    public function test_bonus_and_release_roll_back_together_on_failure(): void
    {
        $this->bet(2, '07', 10000);
        DB::unprepared("CREATE TRIGGER fail_bonus BEFORE INSERT ON draw_bet_bonuses BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        $this->artisan('command:runat430pm')->assertExitCode(1);
        $this->assertDatabaseCount('lotteries', 0);
        $this->assertDatabaseCount('wallet_histories', 0);
        $this->assertDatabaseHas('users', ['id' => 10, 'balance' => 1000]);
        DB::unprepared('DROP TRIGGER fail_bonus');
        $this->release(2, true);
        $this->assertDatabaseHas('users', ['id' => 10, 'balance' => 1500]);
    }

    public function test_settings_save_per_schedule_and_validate_bonus_fields(): void
    {
        $values = ['multiplication' => 80, 'close_before' => 15, 'bonus_percentage' => '2.75', 'bonus_enabled' => 1];
        $this->get(route('admin.lottery-types.edit', 4))->assertOk()->assertSee('Bonus %')->assertSee('Bonus Enable');
        $this->put(route('admin.lottery-types.update', 4), $values)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lottery_clock', ['id' => 4, 'bonus_percentage' => 2.75, 'bonus_enabled' => 1]);
        $this->assertDatabaseHas('lottery_clock', ['id' => 2, 'bonus_percentage' => 5]);
        foreach ([-1, 101, 'abc', '1.234'] as $invalid) {
            $this->putJson(route('admin.lottery-types.update', 4), array_replace($values,
                ['bonus_percentage' => $invalid]))->assertUnprocessable()->assertJsonValidationErrors('bonus_percentage');
        }
        $this->putJson(route('admin.lottery-types.update', 4), array_replace($values,
            ['bonus_enabled' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('bonus_enabled');
        $this->put(route('admin.lottery-types.update', 4), array_replace($values,
            ['bonus_percentage' => 0, 'bonus_enabled' => 0]))->assertSessionHasNoErrors();
        $this->get(route('admin.lottery-types'))->assertOk()->assertSee('Bonus Enable');
    }
}
