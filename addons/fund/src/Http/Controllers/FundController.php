<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */

namespace App\Addons\Fund\Http\Controllers;

use App\Addons\Fund\DTO\AddFundDTO;
use App\Addons\Fund\Exceptions\TransferRefusedException;
use App\Exceptions\WrongPaymentException;
use App\Models\Billing\Gateway;
use App\Services\Store\GatewayService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FundController extends \App\Http\Controllers\Controller
{
    public function addFund(Request $request)
    {
        $gateway = $this->findGateway($request->input('gateway'));
        $validated = $request->validate([
            'amount' => 'required|numeric|gt:0|min:'.(float) setting('fund_credit_min_amount', 5).'|max:'.setting('fund_credit_max_amount', 1000),
            'gateway' => ['required', Rule::in([$gateway?->uuid])],
        ]);
        if ($gateway->minimal_amount > $validated['amount']) {
            return back()->with('error', __('store.checkout.minimal_amount', ['amount' => formatted_price($gateway->minimal_amount)]));
        }
        $invoice = AddFundDTO::createInvoice($validated);
        try {
            return $invoice->pay($gateway, $request);
        } catch (WrongPaymentException $e) {
            logger()->error($e->getMessage());
            $message = __('store.checkout.wrong_payment');
            if (auth('admin')->check()) {
                $message .= ' Debug admin : '.$e->getMessage();
            }

            return back()->with('error', $message);
        }
    }

    public function createTransfer(Request $request)
    {
        abort_unless(setting('fund_authorize_transfer_between_accounts', true), 403);
        $validated = $request->validate([
            'recipient' => 'required|email|max:255',
            'amount' => 'required|numeric|gt:0|min:'.(float) setting('fund_transfer_min_amount', 1).'|max:'.setting('fund_transfer_max_amount', 1000),
        ]);
        try {
            AddFundDTO::createTransfer($validated['recipient'], $validated['amount']);
        } catch (TransferRefusedException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('fund::messages.transfer.unexpected_error'));
        }

        return redirect()->back()->with('success', __('fund::messages.transfer.success', ['minutes' => setting('fund_transfer_minutes_delay', 5)]));
    }

    public function cancel(\App\Addons\Fund\Models\FundsTransfer $transfer)
    {
        $customerId = auth('web')->id();
        abort_if($customerId === null || (int) $transfer->customer_id !== (int) $customerId, 404);
        if (! $transfer->cancel()) {
            return back()->with('error', __('fund::messages.transfer.not_cancellable'));
        }

        return redirect()->back()->with('success', __('fund::messages.transfer.cancel'));
    }

    // ClientXCMS filters the gateways by currency since 2.18.
    private function findGateway(mixed $uuid): ?Gateway
    {
        if (! is_string($uuid) || $uuid === 'balance') {
            return null;
        }

        return method_exists(GatewayService::class, 'findAvailableFor')
            ? GatewayService::findAvailableFor($uuid, currency())
            : Gateway::getAvailable()->where('uuid', $uuid)->first();
    }
}
