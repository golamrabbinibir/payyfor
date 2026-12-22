<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreasuryMove extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['moved_on' => 'date'];
    }
}
