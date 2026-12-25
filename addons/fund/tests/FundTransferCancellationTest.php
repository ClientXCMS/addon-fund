<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Addons\Fund\Http\Controllers\FundAdminController;
use App\Addons\Fund\Http\Controllers\FundController;
use App\Addons\Fund\Models\FundsTransfer;
use App\Models\Account\Customer;
use App\Models\ActionLog;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;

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

    public function test_only_a_customer_session_reaches_the_cancellation(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);
        $url = route('fund.cancel_transfer', $transfer);

        $this->assertContains('auth:web', app('router')->getRoutes()->getByName('fund.cancel_transfer')->gatherMiddleware());
        $this->delete($url)->assertRedirect(route('login'));
        $this->be($this->createAdminWithPermissions(['admin.manage_extensions']), 'admin')->delete($url)->assertRedirect(route('login'));

        $this->assertSame('pending', $transfer->fresh()->status);
    }

    public function test_the_cancellation_itself_asks_for_the_customer_of_the_transfer(): void
    {
        foreach ([$this->pendingTransfer($this->sender, $this->recipient), new FundsTransfer] as $transfer) {
            try {
                app(FundController::class)->cancel($transfer);
                $this->fail('a transfer is only found by its customer');
            } catch (HttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }

        $this->assertSame('pending', FundsTransfer::sole()->status);
    }

    public function test_the_staff_cancels_a_pending_transfer_with_the_permission_of_the_extension_only(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);
        $url = '/admin/fund/transfers/'.$transfer->id.'/cancel';

        $this->performAdminAction('DELETE', $url, [], ['admin.manage_invoices'])->assertForbidden();
        $this->assertSame('pending', $transfer->fresh()->status);

        $this->performAdminAction('GET', '/admin/settings/billing/fund_transfers', [], ['admin.manage_extensions'])
            ->assertSee('action="'.route('admin.fund.cancel_transfer', $transfer).'"', false);
        $this->performAdminAction('DELETE', $url, [], ['admin.manage_extensions'])
            ->assertRedirect()->assertSessionHas('success', __('fund::messages.transfer.cancel'));
        $this->assertSame('cancelled', $transfer->fresh()->status);

        $this->performAdminAction('DELETE', $url, [], ['admin.manage_extensions'])
            ->assertRedirect()->assertSessionHas('error', __('fund::messages.transfer.not_cancellable'));
        $log = ActionLog::where('model', FundsTransfer::class)->sole();
        $this->assertSame([ActionLog::RESOURCE_UPDATED, $transfer->id], [$log->action, (int) $log->model_id]);
        $this->assertSame(auth('admin')->id(), (int) $log->staff_id);
    }

    public function test_the_staff_cancellation_checks_the_permission_without_the_help_of_the_route(): void
    {
        $transfer = $this->pendingTransfer($this->sender, $this->recipient);
        $this->be($this->createAdminWithPermissions(['admin.manage_invoices']), 'admin');

        try {
            app(FundAdminController::class)->cancelTransfer($transfer);
            $this->fail('the permission is required');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertSame('pending', $transfer->fresh()->status);
    }

    public function test_the_recipient_of_the_staff_list_leads_to_its_own_page_when_it_has_an_account(): void
    {
        $this->pendingTransfer($this->sender, $this->recipient);
        $this->pendingTransfer($this->sender, $this->recipient, attributes: ['recipient_id' => null, 'recipient_email' => 'nobody@example.com']);

        $html = $this->performAdminAction('GET', '/admin/settings/billing/fund_transfers', [], ['admin.manage_extensions'])->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'href="'.route('admin.customers.show', $this->recipient).'"'));
        $this->assertSame(2, substr_count($html, 'href="'.route('admin.customers.show', $this->sender).'"'));
        $this->assertMatchesRegularExpression('#<span class="text-gray-500">nobody@example\.com</span>#', $html);
    }

    public function test_the_messages_of_the_cancellation_exist_in_every_language(): void
    {
        foreach (glob(addon_path('fund', 'lang/*/messages.php')) as $file) {
            $this->assertNotEmpty((require $file)['transfer']['not_cancellable'] ?? null, $file);
        }
    }
}
