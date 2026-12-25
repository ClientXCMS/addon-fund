<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */

namespace App\Addons\Fund\Models;

use App\Models\Account\Customer;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $customer_id
 * @property int|null $recipient_id
 * @property string|null $recipient_email
 * @property string $amount
 * @property string $currency
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $transferred_at
 * @property \Illuminate\Support\Carbon|null $transferable_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Customer $customer
 * @property-read Customer|null $recipient
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereCurrency($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereCustomerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereRecipientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereTransferableAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereTransferredAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FundsTransfer whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class FundsTransfer extends \Illuminate\Database\Eloquent\Model
{
    protected $table = 'funds_transfers';

    protected $fillable = ['customer_id', 'recipient_id', 'recipient_email', 'amount', 'currency', 'status', 'transferred_at', 'transferable_at'];

    protected $casts = [
        'transferred_at' => 'datetime',
        'transferable_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function recipient()
    {
        return $this->belongsTo(Customer::class, 'recipient_id');
    }

    public function makeTransfer(): bool
    {
        return DB::transaction(function () {
            $transfer = static::lockForUpdate()->find($this->id);
            if ($transfer?->status !== 'pending') {
                return false;
            }
            // Sorted, so that two opposite transfers never wait for each other.
            $accounts = Customer::whereKey([$transfer->customer_id, $transfer->recipient_id])->orderBy('id')->lockForUpdate()->get();
            $sender = $accounts->find($transfer->customer_id);
            $recipient = $accounts->find($transfer->recipient_id);
            $possible = $sender && $recipient && $transfer->amount > 0 && $transfer->amount <= $sender->balance;
            $transfer->update([
                'status' => $possible ? 'completed' : 'failed',
                'transferred_at' => $possible ? now() : null,
            ]);
            if ($possible) {
                $sender->addFund(-$transfer->amount, 'Transfer #'.$transfer->id);
                $recipient->addFund($transfer->amount, 'Transfer #'.$transfer->id);
            }

            return $possible;
        }, 3);
    }

    public function cancel(): bool
    {
        return static::whereKey($this->id)->where('status', 'pending')->update(['status' => 'cancelled']) === 1;
    }
}
