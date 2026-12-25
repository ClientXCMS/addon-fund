<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */

namespace App\Addons\Fund\DTO;

use App\Addons\Fund\Exceptions\TransferRefusedException;
use App\Addons\Fund\Models\FundsTransfer;
use App\Core\Gateway\BalanceType;
use App\Events\Core\Invoice\InvoiceCreated;
use App\Models\Account\Customer;
use App\Models\Billing\Invoice;
use App\Models\Billing\InvoiceItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddFundDTO
{
    const ADD_FUND_TYPE = 'add_fund';

    public int $invoiceId;

    public function __construct(int $invoiceId)
    {
        $this->invoiceId = $invoiceId;
    }

    /** Credit bought with a payment: what was paid with the balance of the account was already in it. */
    public static function getMinInvoiceValue(): float
    {
        $items = InvoiceItem::where('type', self::ADD_FUND_TYPE)
            ->whereHas('invoice', fn ($query) => $query->where('customer_id', auth('web')->id())->where('status', Invoice::STATUS_PAID)->where('paymethod', '!=', BalanceType::UUID))
            ->with('invoice')
            ->get();

        return round((float) $items->sum(fn (InvoiceItem $item) => max(0, $item->unit_price_ht - $item->invoice->balance)), 2);
    }

    public static function createTransfer(string $recipient, float $amount): void
    {
        // The column may be missing until the migrations are run.
        $keepsEmail = Schema::hasColumn('funds_transfers', 'recipient_email');
        DB::transaction(function () use ($recipient, $amount, $keepsEmail) {
            // The lock comes before any other read: a waiting request then sees the transfer recorded by the previous one.
            $customer = Customer::whereKey(auth('web')->id())->lockForUpdate()->firstOrFail();
            $recipientId = Customer::where('email', $recipient)->value('id');
            self::refuseTransfer($customer, $amount, $keepsEmail ? ['recipient_email' => $recipient] : ['recipient_id' => $recipientId]);
            if (! $keepsEmail && ! $recipientId) {
                return;
            }

            FundsTransfer::create([
                'customer_id' => $customer->id,
                'recipient_id' => $recipientId,
                'amount' => $amount,
                'currency' => currency(),
                'status' => 'pending',
                'transferable_at' => now()->addMinutes(setting('fund_transfer_minutes_delay', 5)),
            ] + ($keepsEmail ? ['recipient_email' => $recipient] : []));
        }, 3);
    }

    private static function refuseTransfer(Customer $customer, float $amount, array $recipient): void
    {
        if (FundsTransfer::where('customer_id', $customer->id)->where('status', 'pending')->where($recipient)->exists()) {
            throw new TransferRefusedException(__('fund::messages.transfer.already_pending'));
        }
        if ($amount > $customer->balance) {
            throw new TransferRefusedException(__('fund::messages.transfer.not_enough_funds'));
        }
        if ($amount > setting('fund_transfer_max_amount', 1000)) {
            throw new TransferRefusedException(__('fund::messages.transfer.max_amount', ['amount' => setting('fund_transfer_max_amount', 1000)]));
        }
        if ($amount < setting('fund_transfer_min_amount', 1)) {
            throw new TransferRefusedException(__('fund::messages.transfer.min_amount', ['amount' => setting('fund_transfer_min_amount', 1)]));
        }
        if (self::getMinInvoiceValue() < setting('fund_transfer_min_invoice', 5)) {
            throw new TransferRefusedException(__('fund::messages.transfer.min_invoice', ['amount' => formatted_price(setting('fund_transfer_min_invoice', 5))]));
        }
    }

    public function invoice()
    {
        return Invoice::find($this->invoiceId);
    }

    public function getAmount(): float
    {
        return $this->invoice()->subtotal;
    }

    public function getCurrency(): string
    {
        return $this->invoice()->currency;
    }

    public function getCustomerId(): int
    {
        return $this->invoice()->customer_id;
    }

    public static function createInvoice(array $validated)
    {
        $amount = $validated['amount'];
        $days = setting('remove_pending_invoice', 0) != 0 ? setting('remove_pending_invoice') : 7;
        $invoice = DB::transaction(function () use ($validated, $amount, $days) {
            $invoice = Invoice::create([
                'customer_id' => auth()->id(),
                'due_date' => now()->addDays($days),
                'total' => $amount,
                'subtotal' => $amount,
                'currency' => currency(),
                'notes' => 'Credit added to account',
                'paymethod' => $validated['gateway'],
                'invoice_number' => Invoice::generateInvoiceNumber(),
            ]);
            $invoice->items()->create([
                'invoice_id' => $invoice->id,
                'description' => 'Credit added to account',
                'name' => __('fund::messages.invoice.add_credit', ['amount' => $validated['amount']]),
                'quantity' => 1,
                'unit_price_ht' => $amount,
                'unit_price_ttc' => $amount,
                'unit_setup_ht' => 0,
                'unit_setup_ttc' => 0,
                'total' => $amount,
                'tax' => 0,
                'subtotal' => $amount,
                'discount' => [],
                'type' => AddFundDTO::ADD_FUND_TYPE,
                'related_id' => $invoice->id,
                'data' => [],
            ]);

            return $invoice;
        });
        event(new InvoiceCreated($invoice));

        return $invoice;
    }
}
