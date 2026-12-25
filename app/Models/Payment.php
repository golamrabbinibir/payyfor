<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;

    public const METHODS = ['Bank', 'bKash', 'Nagad', 'Cash', 'Other'];
    /** Suppliers are paid in USDT. */
    public const USDT_METHODS = ['Binance', 'USDT TRC20', 'USDT BEP20', 'Other'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'bank_account_id' => 'integer', 'created_by' => 'integer', 'paid_on' => 'date', 'entry_ids' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
