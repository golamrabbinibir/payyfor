<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorMessage extends Model
{
    protected $fillable = ['visitor_chat_id', 'from_team', 'body', 'read_at'];

    protected function casts(): array
    {
        return ['visitor_chat_id' => 'integer', 'from_team' => 'boolean', 'read_at' => 'datetime'];
    }

    public static function unreadForAdmin()
    {
        return static::whereNull('read_at')->where('from_team', false);
    }
}
