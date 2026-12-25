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
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__.'/FundTestCase.php';

class FundSettingsBoundsTest extends FundTestCase
{
    private const SETTINGS = [
        'fund_credit_min_amount' => 5,
        'fund_credit_max_amount' => 340,
        'fund_transfer_min_amount' => 7,
        'fund_transfer_max_amount' => 210,
        'fund_transfer_minutes_delay' => 9,
        'fund_transfer_min_invoice' => 3,
    ];

    public static function refused(): array
    {
        return [
            'credit minimum at zero' => ['fund_credit_min_amount', 0],
            'negative credit minimum' => ['fund_credit_min_amount', -5],
            'credit maximum under its minimum' => ['fund_credit_max_amount', 4],
            'transfer minimum at zero' => ['fund_transfer_min_amount', 0],
            'negative transfer minimum' => ['fund_transfer_min_amount', -5],
            'transfer maximum under its minimum' => ['fund_transfer_max_amount', 6],
            'no delay' => ['fund_transfer_minutes_delay', 0],
            'negative deposit' => ['fund_transfer_min_invoice', -1],
        ];
    }

    #[DataProvider('refused')]
    public function test_a_value_out_of_its_bounds_is_refused(string $field, int $value): void
    {
        $this->performAdminAction('PUT', '/admin/fund/settings', [$field => $value] + self::SETTINGS)
            ->assertUnprocessable()->assertOnlyJsonValidationErrors($field);

        $this->assertSame(0, Setting::whereIn('name', array_keys(self::SETTINGS))->count());
    }

    public function test_a_maximum_is_compared_with_the_decimals_of_its_minimum(): void
    {
        $this->performAdminAction('PUT', '/admin/fund/settings', ['fund_credit_min_amount' => 5.5, 'fund_credit_max_amount' => 5.2] + self::SETTINGS)
            ->assertUnprocessable()->assertOnlyJsonValidationErrors('fund_credit_max_amount');
    }

    public function test_the_bounds_themselves_are_accepted(): void
    {
        $settings = [
            'fund_credit_min_amount' => 1,
            'fund_credit_max_amount' => 1,
            'fund_transfer_min_amount' => 1,
            'fund_transfer_max_amount' => 1,
            'fund_transfer_minutes_delay' => 1,
            'fund_transfer_min_invoice' => 0,
        ];

        $this->performAdminAction('PUT', '/admin/fund/settings', $settings)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals($settings, Setting::whereIn('name', array_keys($settings))->pluck('value', 'name')->all());
    }

    public function test_a_customer_moves_a_positive_amount_whatever_the_stored_minimum(): void
    {
        Setting::updateSettings(['fund_transfer_min_amount' => -50, 'fund_credit_min_amount' => -50, 'fund_transfer_min_invoice' => 0]);
        $recipient = Customer::factory()->create();
        $this->actingAs(Customer::factory()->create(['balance' => 100]), 'web')->from('/');

        $this->post(route('fund.create_transfer'), ['recipient' => $recipient->email, 'amount' => -20])->assertSessionHasErrors('amount');
        $this->post(route('fund.add_fund'), ['amount' => -20, 'gateway' => 'balance'])->assertSessionHasErrors('amount');

        $this->assertSame(0, FundsTransfer::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_the_page_is_saved_with_the_transfers_turned_on_then_off_then_on(): void
    {
        $name = 'fund_authorize_transfer_between_accounts';
        $this->assertMatchesRegularExpression('/\schecked\s/', $this->transferCheckbox(), 'transfers are turned on by default');

        foreach ([true, false, true] as $on) {
            preg_match('/value="([^"]*)"/', $this->transferCheckbox(), $value);
            // A browser sends the value of a ticked box, and nothing for the others.
            $this->performAdminAction('PUT', '/admin/fund/settings', self::SETTINGS + ($on ? [$name => $value[1]] : []))
                ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');
            setting()->set(Setting::where('name', $name)->pluck('value', 'name')->all());

            $this->assertSame($on, (bool) setting($name, ! $on));
            $this->assertSame($on, preg_match('/\schecked\s/', $this->transferCheckbox()) === 1);
        }
    }

    public function test_the_transfers_are_turned_on_or_off_and_nothing_else(): void
    {
        $this->performAdminAction('PUT', '/admin/fund/settings', ['fund_authorize_transfer_between_accounts' => 'maybe'] + self::SETTINGS)
            ->assertUnprocessable()->assertOnlyJsonValidationErrors('fund_authorize_transfer_between_accounts');
    }

    private function transferCheckbox(): string
    {
        $html = $this->performAdminAction('GET', '/admin/settings/store/fund')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<input type="checkbox"[^>]*name="fund_authorize_transfer_between_accounts"[^>]*>/', $html, $input));

        return $input[0];
    }
}
