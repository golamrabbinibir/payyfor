<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A customer asking for money to be added to one of their ad accounts. */
class FundRequest extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending'];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    // Some hosts hand numbers back as text; ids are compared exactly, so they are cast.
    protected function casts(): array
    {
        return ['client_id' => 'integer', 'entry_id' => 'integer'];
    }
}
