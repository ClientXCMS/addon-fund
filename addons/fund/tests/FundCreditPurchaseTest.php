<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Events\Core\Invoice\InvoiceCreated;
use App\Http\Middleware\ThrottleRequests;
use App\Models\Account\Customer;
use App\Models\Billing\Gateway;
use App\Models\Billing\Invoice;
use App\Services\Core\PaymentTypeService;
use App\Services\Store\CurrencyService;
use Illuminate\Routing\Middleware\ThrottleRequests as BaseThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\Gateway\CurrencyBoundGatewayType;

require_once __DIR__.'/FundTestCase.php';

class FundCreditPurchaseTest extends FundTestCase
{
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->gateway('bank_transfert');
        $this->customer = Customer::factory()->create(['balance' => 100]);
        $this->be($this->customer, 'web');
    }

    public function test_a_credit_is_paid_with_an_active_gateway_other_than_the_balance(): void
    {
        $this->gateway('balance');
        foreach (['balance', 'unknown', ['bank_transfert']] as $uuid) {
            $this->buy($uuid)->assertSessionHasErrors('gateway');
        }
        foreach (['hidden', 'unreferenced'] as $status) {
            Gateway::where('uuid', 'bank_transfert')->update(['status' => $status]);
            $this->buy()->assertSessionHasErrors('gateway');
        }
        $this->assertSame(0, Invoice::count());

        Gateway::where('uuid', 'bank_transfert')->update(['status' => 'active']);
        $this->buy()->assertSessionHasNoErrors();
        $this->assertSame('bank_transfert', Invoice::sole()->paymethod);
        $this->assertBalance(100, $this->customer);
    }

    public function test_a_credit_is_paid_with_a_gateway_that_takes_its_currency(): void
    {
        CurrencyBoundGatewayType::$payments = [];
        app(PaymentTypeService::class)->add(CurrencyBoundGatewayType::UUID, CurrencyBoundGatewayType::class);
        $this->gateway(CurrencyBoundGatewayType::UUID);

        $this->assertSame(['bank_transfert'], $this->gatewaysOfTheFormIn('EUR'));
        $this->buy(CurrencyBoundGatewayType::UUID)->assertSessionHasErrors('gateway');
        $this->assertSame([0, []], [Invoice::count(), CurrencyBoundGatewayType::$payments]);

        $this->assertSame(['bank_transfert', CurrencyBoundGatewayType::UUID], $this->gatewaysOfTheFormIn('USD'));
        $this->buy(CurrencyBoundGatewayType::UUID)->assertRedirect('/paid');
        $this->assertSame(['USD', ['USD']], [Invoice::sole()->currency, CurrencyBoundGatewayType::$payments]);
    }

    public function test_the_form_gives_way_to_a_message_without_any_gateway(): void
    {
        Gateway::where('uuid', 'bank_transfert')->delete();
        $this->gateway('balance');

        $this->get(route('front.payment-methods.index'))->assertOk()->assertSee(__('fund::messages.card.error'))->assertDontSee(route('fund.add_fund'));
    }

    public function test_the_invoice_of_a_credit_is_recorded_with_its_line_or_not_at_all(): void
    {
        DB::listen(function ($query) {
            if (str_starts_with($query->sql, 'insert into `invoice_items`')) {
                throw new RuntimeException('interrupted');
            }
        });

        $this->buy()->assertServerError();

        $this->assertSame(0, Invoice::count());
    }

    public function test_the_invoice_of_a_credit_is_announced_once_recorded(): void
    {
        $level = DB::transactionLevel();
        $announced = [];
        Event::listen(InvoiceCreated::class, function (InvoiceCreated $event) use (&$announced) {
            $announced[] = [$event->invoice->items()->count(), DB::transactionLevel()];
        });

        $this->buy();

        $this->assertSame([[1, $level]], $announced);
    }

    // Before 2.18, ClientXCMS uses the limiter of Laravel, where routes share their count.
    public static function limiters(): array
    {
        return ['ClientXCMS' => [ThrottleRequests::class], 'Laravel' => [BaseThrottleRequests::class]];
    }

    #[DataProvider('limiters')]
    public function test_a_customer_is_asked_to_wait_after_six_credits_in_a_minute(string $limiter): void
    {
        app('router')->aliasMiddleware('throttle', $limiter);
        $this->freezeTime();
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->buy('unknown')->assertRedirect();
        }
        $this->buy()->assertTooManyRequests();
        $this->assertSame(0, Invoice::count());
        $this->post(route('fund.create_transfer'))->assertRedirect();

        $this->travel(61)->seconds();
        $this->buy()->assertSessionHasNoErrors();
        $this->assertSame(1, Invoice::count());
    }

    private function gateway(string $uuid): void
    {
        Gateway::forceCreate(['uuid' => $uuid, 'name' => $uuid, 'status' => 'active', 'minimal_amount' => 0]);
    }

    private function buy(string|array $gateway = 'bank_transfert'): TestResponse
    {
        return $this->from('/')->post(route('fund.add_fund'), ['amount' => 20, 'gateway' => $gateway]);
    }

    private function gatewaysOfTheFormIn(string $currency): array
    {
        $page = $this->withSession([CurrencyService::KEY_NAME => $currency])->get(route('front.payment-methods.index'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<select[^>]*name="gateway".*?<\/select>/s', $page, $select));
        preg_match_all('/<option[^>]*value="([^"]+)"/', $select[0], $options);

        return $options[1];
    }
}
