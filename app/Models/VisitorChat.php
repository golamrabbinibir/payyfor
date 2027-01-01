<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One website visitor's conversation with the team. */
class VisitorChat extends Model
{
    protected $fillable = ['name', 'phone'];

    public function messages()
    {
        return $this->hasMany(VisitorMessage::class);
    }
}
