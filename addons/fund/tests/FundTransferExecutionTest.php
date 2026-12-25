<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Addons\Fund\Models\FundsTransfer;
use App\Models\Account\Customer;
use App\Models\ActionLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__.'/FundTestCase.php';

class FundTransferExecutionTest extends FundTestCase
{
    private Customer $sender;

    private Customer $recipient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sender = Customer::factory()->create(['balance' => 100]);
        $this->recipient = Customer::factory()->create(['balance' => 0]);
    }

    public function test_a_transfer_loaded_by_two_runs_is_executed_once(): void
    {
        $id = $this->pendingTransfer($this->sender, $this->recipient)->id;
        [$first, $second] = [FundsTransfer::find($id), FundsTransfer::find($id)];

        $this->assertTrue($first->makeTransfer());
        $this->assertFalse($second->makeTransfer());

        $this->assertBalance(80, $this->sender);
        $this->assertBalance(20, $this->recipient);
        $this->assertSame('completed', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->transferred_at);
        $this->assertSame(2, ActionLog::where('action', ActionLog::BALANCE_CHANGED)->count(), 'one history line for each account');
    }

    public function test_the_transfer_and_both_accounts_are_locked_before_any_write(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = [$query->sql, $query->bindings];
        });

        $transfer->makeTransfer();

        $locks = array_values(array_filter($queries, fn ($query) => str_contains($query[0], 'for update')));
        $this->assertCount(2, $locks);
        $this->assertStringContainsString('funds_transfers', $locks[0][0]);
        $this->assertStringContainsString('customers', $locks[1][0]);
        $this->assertStringContainsString('order by `id` asc', $locks[1][0], 'two opposite transfers take the accounts in the same order');
        $firstWrite = array_key_first(array_filter($queries, fn ($query) => str_starts_with($query[0], 'update')));
        $this->assertGreaterThan(array_search($locks[1], $queries, true), $firstWrite);
    }

    #[DataProvider('closedStatuses')]
    public function test_a_transfer_that_is_no_longer_pending_moves_nothing(string $status): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);
        FundsTransfer::whereKey($transfer->id)->update(['status' => $status]);

        $this->assertFalse($transfer->makeTransfer());

        $this->assertSame($status, $transfer->fresh()->status);
        $this->assertBalance(100, $this->sender);
        $this->assertBalance(0, $this->recipient);
    }

    public static function closedStatuses(): array
    {
        return [['completed'], ['cancelled'], ['failed']];
    }

    public function test_the_balance_is_read_when_the_money_moves(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient)->load('customer');
        Customer::whereKey($this->sender->id)->update(['balance' => 10]);

        $this->assertFalse($transfer->makeTransfer());

        $this->assertSame('failed', $transfer->fresh()->status);
        $this->assertNull($transfer->fresh()->transferred_at);
        $this->assertBalance(10, $this->sender);
        $this->assertBalance(0, $this->recipient);
    }

    public function test_the_whole_balance_can_be_transferred_and_not_more(): void
    {
        $this->pendingTransfer($this->sender, $this->recipient, 100);
        $this->pendingTransfer($this->sender, $this->recipient, 0.01);

        Artisan::call('fund:transfer');

        $this->assertSame(['completed', 'failed'], FundsTransfer::orderBy('id')->pluck('status')->all());
        $this->assertBalance(0, $this->sender);
        $this->assertBalance(100, $this->recipient);
    }

    public function test_only_a_positive_amount_is_transferred(): void
    {
        Customer::whereKey($this->recipient->id)->update(['balance' => 50]);
        $transfer = $this->pendingTransfer($this->sender, $this->recipient, -20);

        $this->assertFalse($transfer->makeTransfer());

        $this->assertSame('failed', $transfer->fresh()->status);
        $this->assertBalance(100, $this->sender);
        $this->assertBalance(50, $this->recipient);
    }

    public function test_a_transfer_with_a_deleted_account_fails_and_the_next_one_goes(): void
    {
        $deleted = Customer::factory()->create(['balance' => 0]);
        $this->pendingTransfer($this->sender, $deleted);
        $this->pendingTransfer($this->sender, $this->recipient);
        Customer::whereKey($deleted->id)->update(['deleted_at' => now()]);

        Artisan::call('fund:transfer');

        $this->assertSame(['failed', 'completed'], FundsTransfer::orderBy('id')->pluck('status')->all());
        $this->assertBalance(80, $this->sender);
        $this->assertBalance(20, $this->recipient);
    }

    public function test_an_interrupted_transfer_leaves_nothing_behind_and_can_be_run_again(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);
        $interrupted = false;
        DB::listen(function ($query) use (&$interrupted) {
            if (! $interrupted && str_contains($query->sql, 'balance +')) {
                $interrupted = true;
                throw new RuntimeException('interrupted');
            }
        });

        try {
            $transfer->makeTransfer();
            $this->fail('the interruption goes up');
        } catch (RuntimeException $e) {
            $this->assertSame('interrupted', $e->getMessage());
        }

        $this->assertSame('pending', $transfer->fresh()->status);
        $this->assertBalance(100, $this->sender);
        $this->assertBalance(0, $this->recipient);

        $this->assertTrue(FundsTransfer::find($transfer->id)->makeTransfer());
        $this->assertBalance(80, $this->sender);
        $this->assertBalance(20, $this->recipient);
    }

    public function test_the_scheduled_run_does_not_overlap_the_previous_one(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'fund:transfer'));

        $this->assertNotNull($event);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(10, $event->expiresAt, 'a killed run holds the next ones for ten minutes at most');
    }
}
