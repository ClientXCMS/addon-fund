<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Addons\Fund\DTO\AddFundDTO;
use App\Addons\Fund\FundServiceProvider;
use App\Addons\Fund\Listeners\AddFundInvoiceCompletedListener;
use App\Events\Core\Invoice\InvoiceCompleted;
use App\Extensions\ExtensionManager;
use App\Models\Account\Customer;
use App\Models\ActionLog;
use App\Models\Billing\Invoice;
use App\Models\Billing\InvoiceItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FundCreditDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private const AMOUNT = 50.0;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        ExtensionManager::writeExtensionJson([
            'addons' => [[
                'uuid' => 'fund',
                'version' => '1.0.1',
                'type' => 'addon',
                'installed' => true,
                'enabled' => true,
                'api' => ['providers' => [['provider' => FundServiceProvider::class]]],
            ]],
        ]);
        app('extension')->autoload(app());
        $this->assertArrayHasKey(FundServiceProvider::class, app()->getLoadedProviders());
        $this->customer = Customer::factory()->create(['balance' => 0]);
    }

    protected function tearDown(): void
    {
        ExtensionManager::writeExtensionJson([]);
        parent::tearDown();
    }

    public function test_a_paid_credit_invoice_credits_the_balance_once(): void
    {
        [$invoice, $line] = $this->creditInvoice();

        $invoice->complete();

        $this->assertBalance(self::AMOUNT);
        $this->assertNotNull($line->fresh()->delivered_at);
        $this->assertNull($line->fresh()->delivering_at);
        $history = ActionLog::where('action', ActionLog::BALANCE_CHANGED)->where('model_id', $this->customer->id);
        $this->assertSame(1, $history->count(), 'the credit is recorded once in the balance history of the customer');
        $this->assertStringContainsString('#'.$invoice->id, $history->first()->payload['reason']);

        Artisan::call('invoices:delivery');

        $this->assertBalance(self::AMOUNT);
        $this->assertSame(1, $history->count());
    }

    public function test_a_delivery_starting_during_the_credit_leaves_one_credit(): void
    {
        [$invoice, $line] = $this->creditInvoice();
        $started = false;
        $second = null;
        // A second delivery asks for the line while the first one is still running.
        DB::listen(function ($query) use (&$started, &$second, $line) {
            if (! $started && str_contains($query->sql, 'balance +')) {
                $started = true;
                $second = InvoiceItem::find($line->id)->tryDeliver(whenBusy: 'busy');
            }
        });

        $invoice->complete();

        $this->assertTrue($started);
        $this->assertBalance(self::AMOUNT);
        $this->assertSame('busy', $second, 'the second delivery finds the line held by the first one');
        $this->assertNotNull($line->fresh()->delivered_at);
        $this->assertNull($line->fresh()->delivering_at);
    }

    public function test_a_line_held_by_another_delivery_is_left_to_it(): void
    {
        [$invoice, $line] = $this->creditInvoice(Invoice::STATUS_PAID, ['delivering_at' => now()]);

        (new AddFundInvoiceCompletedListener)->handle(new InvoiceCompleted($invoice));

        $this->assertBalance(0.0);
        $this->assertNull($line->fresh()->delivered_at);
        $this->assertNotNull($line->fresh()->delivering_at, 'the other delivery keeps the line');
    }

    public static function waysToCloseAnInvoice(): array
    {
        return [
            'refunded' => ['refund'],
            'cancelled' => ['cancel'],
        ];
    }

    #[DataProvider('waysToCloseAnInvoice')]
    public function test_an_invoice_paid_again_after_being_closed_keeps_its_single_credit(string $close): void
    {
        [$invoice] = $this->creditInvoice();
        $invoice->complete();
        $invoice->fresh()->{$close}();

        $invoice->fresh()->complete(false, allowClosed: true);

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertBalance(self::AMOUNT);
    }

    public static function linesOfAPaidInvoice(): array
    {
        return [
            'credit line awaiting delivery' => [[], 1],
            'credit line already delivered' => [['delivered_at' => '2026-01-01 00:00:00'], 0],
            'line of another type' => [['type' => 'service'], 0],
        ];
    }

    #[DataProvider('linesOfAPaidInvoice')]
    public function test_the_payment_hands_only_credit_lines_awaiting_delivery_to_the_delivery(array $attributes, int $deliveries): void
    {
        [$invoice, $stored] = $this->creditInvoice(Invoice::STATUS_PAID, $attributes);
        $line = new class extends InvoiceItem
        {
            public int $deliveries = 0;

            protected $table = 'invoice_items';

            public function tryDeliver(mixed $whenBusy = false)
            {
                $this->deliveries++;

                return true;
            }
        };
        $line->setRawAttributes($stored->getAttributes(), true);
        $line->exists = true;
        $invoice->setRelation('items', collect([$line]));

        (new AddFundInvoiceCompletedListener)->handle(new InvoiceCompleted($invoice));

        $this->assertSame($deliveries, $line->deliveries);
        $this->assertBalance(0.0);
    }

    private function creditInvoice(string $status = Invoice::STATUS_PENDING, array $line = []): array
    {
        $invoice = Invoice::factory()->create([
            'customer_id' => $this->customer->id,
            'status' => $status,
            'subtotal' => self::AMOUNT,
            'tax' => 0,
            'total' => self::AMOUNT,
        ]);
        $item = InvoiceItem::factory()->create($line + [
            'invoice_id' => $invoice->id,
            'type' => AddFundDTO::ADD_FUND_TYPE,
            'related_id' => $invoice->id,
            'unit_price_ht' => self::AMOUNT,
            'unit_price_ttc' => self::AMOUNT,
        ]);

        return [$invoice, $item];
    }

    private function assertBalance(float $expected): void
    {
        $this->assertEqualsWithDelta($expected, (float) $this->customer->fresh()->balance, 0.001);
    }
}
