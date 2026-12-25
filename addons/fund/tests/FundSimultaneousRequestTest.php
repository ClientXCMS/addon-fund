<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Addons\Fund\DTO\AddFundDTO;
use App\Addons\Fund\Exceptions\TransferRefusedException;
use App\Addons\Fund\Models\FundsTransfer;
use App\Models\Account\Customer;
use App\Models\Admin\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

require_once __DIR__.'/Fixtures/LoadsFundAddon.php';

class FundSimultaneousRequestTest extends TestCase
{
    use DatabaseTruncation;
    use LoadsFundAddon;

    protected function beforeTruncatingDatabase(): void
    {
        RefreshDatabaseState::$migrated = RefreshDatabaseState::$migrated && Schema::hasTable('funds_transfers');
    }

    protected function tearDown(): void
    {
        DB::purge('second_request');
        $this->truncateTablesForAllConnections();
        parent::tearDown();
    }

    public static function addresses(): array
    {
        return ['with an account' => ['known@example.com'], 'without account' => ['nobody@example.com']];
    }

    #[DataProvider('addresses')]
    public function test_two_requests_at_the_same_time_create_a_single_transfer(string $address): void
    {
        Setting::updateSettings(['fund_transfer_min_invoice' => 0]);
        Customer::factory()->create(['email' => 'known@example.com']);
        $this->be(Customer::factory()->create(['balance' => 100]), 'web');
        $started = $waited = false;
        // The second request arrives once the first one is checked and before it is recorded.
        FundsTransfer::creating(function () use (&$started, &$waited, $address) {
            if (! $started) {
                $started = true;
                $waited = $this->secondRequestWaits($address);
            }
        });

        AddFundDTO::createTransfer($address, 20);

        $this->assertTrue($started);
        $this->assertSame(1, FundsTransfer::count());
        $this->assertTrue($waited, 'the second request waits for the first one');

        $refusal = null;
        try {
            AddFundDTO::createTransfer($address, 20);
        } catch (TransferRefusedException $e) {
            $refusal = $e->getMessage();
        }
        $this->assertSame(__('fund::messages.transfer.already_pending'), $refusal);
        $this->assertSame(1, FundsTransfer::count());
    }

    private function secondRequestWaits(string $address): bool
    {
        $default = config('database.default');
        config(['database.connections.second_request' => config('database.connections.'.$default)]);
        DB::setDefaultConnection('second_request');
        try {
            DB::statement('SET SESSION innodb_lock_wait_timeout = 1');
            AddFundDTO::createTransfer($address, 20);

            return false;
        } catch (QueryException $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());

            return true;
        } finally {
            DB::setDefaultConnection($default);
        }
    }

    protected function connectionsToTruncate(): array
    {
        return [config('database.default')];
    }
}
