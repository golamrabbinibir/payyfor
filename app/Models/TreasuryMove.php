<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreasuryMove extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_by' => 'integer', 'moved_on' => 'date'];
    }
}
