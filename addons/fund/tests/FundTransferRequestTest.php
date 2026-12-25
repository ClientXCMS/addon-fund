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
use App\Models\Billing\Gateway;
use App\Models\Billing\Invoice;
use App\Models\Billing\InvoiceItem;
use Database\Seeders\GatewaySeeder;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;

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

    public function test_a_refusal_keeps_its_own_text(): void
    {
        $this->assertSame(__('fund::messages.transfer.not_enough_funds'), $this->visible($this->requestTransfer($this->sender, 'known@example.com', 101))['error']);

        Setting::updateSettings(['fund_transfer_min_invoice' => 5]);

        $this->assertSame(__('fund::messages.transfer.min_invoice', ['amount' => formatted_price(5)]), $this->visible($this->requestTransfer($this->sender, 'known@example.com'))['error']);
        $this->assertSame(0, FundsTransfer::count());
    }

    public function test_the_balance_is_read_when_the_transfer_is_requested(): void
    {
        $this->actingAs($this->sender, 'web');
        Customer::whereKey($this->sender->id)->update(['balance' => 5]);

        $this->assertSame(__('fund::messages.transfer.not_enough_funds'), $this->visible($this->requestTransfer($this->sender, 'known@example.com'))['error']);
        $this->assertSame(0, FundsTransfer::count());
    }

    public function test_an_unexpected_failure_is_reported_and_answered_with_a_general_message(): void
    {
        Exceptions::fake();
        DB::listen(function ($query) {
            if (str_starts_with($query->sql, 'insert into `funds_transfers`')) {
                throw new RuntimeException('internal detail');
            }
        });

        $answer = $this->visible($this->requestTransfer($this->sender, 'known@example.com'));

        $this->assertSame('/', parse_url($answer['location'], PHP_URL_PATH) ?? '/');
        $this->assertSame(__('fund::messages.transfer.unexpected_error'), $answer['error']);
        Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'internal detail');
    }

    public function test_the_general_message_exists_in_every_language(): void
    {
        foreach (glob(addon_path('fund', 'lang/*/messages.php')) as $file) {
            $this->assertNotEmpty((require $file)['transfer']['unexpected_error'] ?? null, $file);
        }
    }

    public static function depositInvoices(): array
    {
        return [
            'paid credit' => ['paid', 'add_fund', true],
            'pending credit' => ['pending', 'add_fund', false],
            'cancelled credit' => ['cancelled', 'add_fund', false],
            'refunded credit' => ['refunded', 'add_fund', false],
            'paid service' => ['paid', 'service', false],
        ];
    }

    #[DataProvider('depositInvoices')]
    public function test_the_required_deposit_counts_the_paid_credits(string $status, string $type, bool $counted): void
    {
        Setting::updateSettings(['fund_transfer_min_invoice' => 5]);
        $this->deposit($this->sender, $status, $type);

        $this->requestTransfer($this->sender, 'known@example.com');

        $this->assertSame($counted ? 1 : 0, FundsTransfer::count());
    }

    public function test_the_required_deposit_adds_up_the_credits_of_the_customer_alone(): void
    {
        Setting::updateSettings(['fund_transfer_min_invoice' => 10]);
        $this->deposit($this->recipient, 'paid', 'add_fund');
        $this->deposit($this->sender, 'paid', 'add_fund');
        $this->requestTransfer($this->sender, 'known@example.com');
        $this->assertSame(0, FundsTransfer::count());

        $this->deposit($this->sender, 'paid', 'add_fund');
        $this->requestTransfer($this->sender, 'known@example.com');
        $this->assertSame(1, FundsTransfer::count());
    }

    public static function creditsPaidWithTheBalance(): array
    {
        return [
            'paid with the balance' => [['paymethod' => 'balance'], false],
            'paid in part with the balance' => [['balance' => 1], false],
            'paid by bank transfer' => [[], true],
        ];
    }

    #[DataProvider('creditsPaidWithTheBalance')]
    public function test_the_required_deposit_leaves_out_what_was_paid_with_the_balance(array $payment, bool $counted): void
    {
        Setting::updateSettings(['fund_transfer_min_invoice' => 5]);
        $this->deposit($this->sender, 'paid', 'add_fund', $payment);

        $this->requestTransfer($this->sender, 'known@example.com');

        $this->assertSame($counted ? 1 : 0, FundsTransfer::count());
    }

    public function test_a_credit_bought_with_the_balance_of_the_account_opens_no_transfer(): void
    {
        $this->seed(GatewaySeeder::class);
        Gateway::where('uuid', 'bank_transfert')->update(['status' => 'active']);
        Setting::updateSettings(['fund_transfer_min_invoice' => 5]);

        // The form refuses the balance, the page of the invoice accepts it.
        $this->actingAs($this->sender, 'web')->post(route('fund.add_fund'), ['amount' => 5, 'gateway' => 'bank_transfert']);
        $invoice = Invoice::where('customer_id', $this->sender->id)->sole();
        $this->assertSame('pending', $invoice->status);
        $payment = $this->get(route('front.invoices.pay', [$invoice, 'balance']));
        $this->get($payment->headers->get('Location'));

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertBalance(100, $this->sender);
        $this->assertSame(__('fund::messages.transfer.min_invoice', ['amount' => formatted_price(5)]), $this->visible($this->requestTransfer($this->sender->fresh(), 'known@example.com'))['error']);
        $this->assertSame(0, FundsTransfer::count());
    }

    // Changing the table ends the transaction of the test: the next class migrates again.
    public function test_the_transfers_work_before_the_migration_and_the_migration_can_be_reverted(): void
    {
        $this->requestTransfer($this->sender, self::UNKNOWN);
        $migration = require addon_path('fund', 'database/migrations/2026_12_24_120000_add_recipient_email_to_funds_transfers_table.php');
        RefreshDatabaseState::$migrated = false;

        $migration->down();
        $migration->down();
        // Laravel still counts the transaction that the change of table has just ended.
        DB::getPdo()->beginTransaction();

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

    private function deposit(Customer $customer, string $status, string $type, array $payment = []): void
    {
        $invoice = Invoice::factory()->create($payment + ['customer_id' => $customer->id, 'status' => $status, 'paymethod' => 'bank_transfert']);
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'type' => $type, 'related_id' => $invoice->id, 'unit_price_ht' => 5, 'unit_price_ttc' => 5]);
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
