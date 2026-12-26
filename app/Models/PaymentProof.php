<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentProof extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'bank_account_id' => 'integer', 'payment_id' => 'integer', 'entry_ids' => 'array'];
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function bank()
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
