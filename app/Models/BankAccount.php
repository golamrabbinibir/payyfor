<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    public const TYPES = ['Bank', 'bKash', 'Nagad'];

    protected $guarded = ['id'];

    protected $attributes = ['type' => 'Bank', 'active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function label(): string
    {
        return $this->bank_name . ' · ' . $this->account_number;
    }
}
