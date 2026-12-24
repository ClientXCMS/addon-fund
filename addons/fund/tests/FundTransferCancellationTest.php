<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Addons\Fund\Models\FundsTransfer;
use App\Models\Account\Customer;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__.'/FundTestCase.php';

class FundTransferCancellationTest extends FundTestCase
{
    private Customer $sender;

    private Customer $recipient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sender = Customer::factory()->create(['balance' => 100]);
        $this->recipient = Customer::factory()->create(['balance' => 0]);
    }

    public function test_a_pending_transfer_is_cancelled_and_never_leaves(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);

        $this->actingAs($this->sender, 'web')->from('/')->delete(route('fund.cancel_transfer', $transfer))
            ->assertRedirect('/')->assertSessionHas('success', __('fund::messages.transfer.cancel'));
        Artisan::call('fund:transfer');

        $this->assertSame('cancelled', $transfer->fresh()->status);
        $this->assertBalance(100, $this->sender);
        $this->assertBalance(0, $this->recipient);
    }

    #[DataProvider('closedStatuses')]
    public function test_a_closed_transfer_keeps_its_status(string $status): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient, attributes: ['status' => $status]);

        $this->actingAs($this->sender, 'web')->from('/')->delete(route('fund.cancel_transfer', $transfer))
            ->assertRedirect('/')->assertSessionHas('error', __('fund::messages.transfer.not_cancellable'))->assertSessionMissing('success');

        $this->assertSame($status, $transfer->fresh()->status);
    }

    public static function closedStatuses(): array
    {
        return [['completed'], ['cancelled'], ['failed']];
    }

    public function test_a_transfer_executed_since_it_was_read_is_not_cancelled(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);
        FundsTransfer::find($transfer->id)->makeTransfer();

        $this->assertSame('pending', $transfer->status);
        $this->assertFalse($transfer->cancel());

        $this->assertSame('completed', $transfer->fresh()->status);
    }

    public function test_the_transfer_of_another_customer_is_not_found(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);

        $this->actingAs($this->recipient, 'web')->delete(route('fund.cancel_transfer', $transfer))->assertNotFound();

        $this->assertSame('pending', $transfer->fresh()->status);
    }

    public function test_the_messages_of_the_cancellation_exist_in_every_language(): void
    {
        foreach (glob(addon_path('fund', 'lang/*/messages.php')) as $file) {
            $this->assertNotEmpty((require $file)['transfer']['not_cancellable'] ?? null, $file);
        }
    }
}
