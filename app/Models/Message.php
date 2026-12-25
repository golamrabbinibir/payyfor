<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['user_id', 'sender_id', 'body', 'read_at'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'sender_id' => 'integer', 'read_at' => 'datetime'];
    }

    /** Written by the customer or supplier and not yet opened by the admin. */
    public static function unreadForAdmin()
    {
        return static::whereNull('read_at')->whereColumn('sender_id', 'user_id');
    }
}
