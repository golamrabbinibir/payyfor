<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;

    public const METHODS = ['Bank', 'bKash', 'Nagad', 'Cash', 'Other'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'entry_ids' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
