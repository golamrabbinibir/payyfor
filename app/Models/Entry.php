<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Entry extends Model
{
    use SoftDeletes;

    public const STATUSES = ['done', 'pending', 'cancelled'];

    protected $guarded = ['id'];

    // Keeps the full number out of any array/JSON output.
    protected $hidden = ['card_number'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'card_number' => 'encrypted'];
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function sellTotal(): int
    {
        return Money::cost($this->dollar_cents, $this->sell_rate);
    }

    public function buyTotal(): ?int
    {
        return $this->buy_rate === null ? null : Money::cost($this->dollar_cents, $this->buy_rate);
    }

    public function maskedCard(): string
    {
        return '•••• ' . $this->card_last4;
    }

    public function fullCard(): string
    {
        return trim(chunk_split($this->card_number, 4, ' '));
    }
}
