<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Addons\Fund\Models\FundsTransfer;
use App\Models\Account\Customer;
use App\Models\Admin\Setting;
use App\Models\Billing\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/FundTestCase.php';

class FundTransferRequestTest extends FundTestCase
{
    private const UNKNOWN = 'nobody@example.com';

    private Customer $sender;

    private Customer $recipient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::updateSettings(['fund_transfer_min_invoice' => 0]);
        $this->sender = Customer::factory()->create(['balance' => 100]);
        $this->recipient = Customer::factory()->create(['balance' => 0, 'email' => 'known@example.com']);
    }

    public function test_every_fund_route_leads_a_visitor_to_the_sign_in(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);

        $this->post(route('fund.add_fund'), ['amount' => 20, 'gateway' => 'balance'])->assertRedirect(route('login'));
        $this->post(route('fund.create_transfer'), ['amount' => 20, 'recipient' => 'known@example.com'])->assertRedirect(route('login'));
        $this->delete(route('fund.cancel_transfer', $transfer))->assertRedirect(route('login'));

        $this->assertSame(0, Invoice::count());
        $this->assertSame(1, FundsTransfer::count());
        $this->assertSame('pending', $transfer->fresh()->status);
    }

    public function test_the_answer_and_the_history_are_the_same_for_every_address(): void
    {
        $answers = $histories = [];
        foreach (['KNOWN@example.com', self::UNKNOWN] as $email) {
            $sender = Customer::factory()->create(['balance' => 100]);
            $first = $this->visible($this->requestTransfer($sender, $email));
            $histories[] = $this->history($sender, $email);
            $again = $this->visible($this->requestTransfer($sender, $email));
            $transfer = FundsTransfer::where('customer_id', $sender->id)->sole();
            $cancelled = $this->visible($this->from('/')->delete(route('fund.cancel_transfer', $transfer)));
            $answers[] = [$first, $again, $cancelled];
        }

        $this->assertSame($answers[0], $answers[1]);
        $this->assertSame($histories[0], $histories[1]);
        $this->assertSame(__('fund::messages.transfer.success', ['minutes' => 5]), $answers[0][0]['success']);
        $this->assertSame(__('fund::messages.transfer.already_pending'), $answers[0][1]['error']);
        $this->assertSame(__('fund::messages.transfer.cancel'), $answers[0][2]['success']);
        $this->assertStringContainsString('EMAIL', $histories[0]);
    }

    public function test_a_pending_transfer_only_holds_its_own_address(): void
    {
        foreach ([self::UNKNOWN, 'nobody-else@example.com', 'known@example.com'] as $email) {
            $this->assertNull($this->visible($this->requestTransfer($this->sender, $email))['error'], $email);
        }

        $this->assertSame(3, FundsTransfer::where('status', 'pending')->count());
    }

    public function test_only_a_transfer_to_an_account_moves_money(): void
    {
        $this->requestTransfer($this->sender, self::UNKNOWN);
        $this->requestTransfer($this->sender, 'known@example.com');
        $this->travel(6)->minutes();

        Artisan::call('fund:transfer');

        $this->assertSame([self::UNKNOWN => 'failed', 'known@example.com' => 'completed'], FundsTransfer::pluck('status', 'recipient_email')->all());
        $this->assertBalance(80, $this->sender);
        $this->assertBalance(20, $this->recipient);
    }

    public function test_the_staff_reads_the_address_of_a_transfer_without_account(): void
    {
        $this->requestTransfer($this->sender, self::UNKNOWN);

        $this->performAdminAction('GET', '/admin/settings/billing/fund_transfers', [], ['admin.manage_extensions'])->assertOk()->assertSee(self::UNKNOWN);
    }

    public function test_the_request_is_refused_when_transfers_are_turned_off(): void
    {
        Setting::updateSettings(['fund_authorize_transfer_between_accounts' => false]);

        $this->requestTransfer($this->sender, 'known@example.com')->assertForbidden();
        $this->assertSame(0, FundsTransfer::count());

        Setting::updateSettings(['fund_authorize_transfer_between_accounts' => 'true']);

        $this->requestTransfer($this->sender, 'known@example.com')->assertRedirect('/')->assertSessionHas('success');
        $this->assertSame(1, FundsTransfer::count());
    }

    // Changing the table ends the transaction of the test: the next class migrates again.
    public function test_the_transfers_work_before_the_migration_and_the_migration_can_be_reverted(): void
    {
        $this->requestTransfer($this->sender, self::UNKNOWN);
        $migration = require addon_path('fund', 'database/migrations/2026_12_24_120000_add_recipient_email_to_funds_transfers_table.php');
        RefreshDatabaseState::$migrated = false;

        $migration->down();
        $migration->down();

        $this->assertFalse(Schema::hasColumn('funds_transfers', 'recipient_email'));
        $this->assertSame(0, FundsTransfer::count(), 'a transfer without account has no place in the former table');
        $unknown = $this->visible($this->requestTransfer($this->sender, self::UNKNOWN));
        $known = $this->visible($this->requestTransfer($this->sender, 'known@example.com'));
        $this->assertSame($unknown, $known);
        $this->assertSame(__('fund::messages.transfer.already_pending'), $this->visible($this->requestTransfer($this->sender, 'known@example.com'))['error']);
        $this->assertSame([$this->recipient->id], FundsTransfer::pluck('recipient_id')->all());
        $this->assertStringContainsString('EMAIL', $this->history($this->sender, 'known@example.com'));

        $migration->up();
        $migration->up();

        $this->assertTrue(Schema::hasColumn('funds_transfers', 'recipient_email'));
        $this->assertStringContainsString('EMAIL', $this->history($this->sender, 'known@example.com'));
    }

    private function requestTransfer(Customer $sender, string $email, float $amount = 20): TestResponse
    {
        return $this->actingAs($sender, 'web')->from('/')->post(route('fund.create_transfer'), ['recipient' => $email, 'amount' => $amount]);
    }

    private function visible(TestResponse $response): array
    {
        return [
            'status' => $response->getStatusCode(),
            'location' => $response->headers->get('Location'),
            'success' => session('success'),
            'error' => session('error'),
            'errors' => session('errors')?->all(),
        ];
    }

    private function history(Customer $sender, string $email): string
    {
        $this->actingAs($sender, 'web');
        // The inputs of the core carry a random identifier.
        $html = preg_replace('/"(amount|recipient)\d+"/', '"$1"', view('fund::card')->render());
        $ids = FundsTransfer::where('customer_id', $sender->id)->pluck('id')->map(fn ($id) => '/cancel_transfer/'.$id)->all();

        return str_replace([$email, ...$ids], ['EMAIL', ...array_fill(0, count($ids), '/cancel_transfer/ID')], $html);
    }
}
