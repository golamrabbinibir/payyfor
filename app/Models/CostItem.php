<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CostItem extends Model
{
    public const TYPES = ['salary' => 'Salaries', 'expense' => 'Expenses', 'subscription' => 'Subscriptions', 'income' => 'Other income'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_by' => 'integer', 'spent_on' => 'date'];
    }
}
