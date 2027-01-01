<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Entry extends Model
{
    use SoftDeletes;

    public const STATUSES = ['done', 'refund'];

    protected $guarded = ['id'];

    // Keeps the full number out of any array/JSON output.
    protected $hidden = ['card_number'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'vendor_id' => 'integer', 'created_by' => 'integer', 'entry_date' => 'date', 'card_number' => 'encrypted'];
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** One line for an ad account in the form's list. The ID is left out when it is just the name. */
    public static function accountLabel(?string $id, ?string $name, ?string $client): string
    {
        if (blank($name) && blank($id)) {
            return '';
        }

        return implode(' · ', array_filter([$id === mb_substr((string) $name, 0, 40) ? null : $id, $name, $client]));
    }

    /** The ad account ID, or nothing when only one name or ID was typed. */
    /** What screens and bills show: the typed transaction or reference ID, or our own code without one. */
    public function number(): string
    {
        return filled($this->txn_id) ? (string) $this->txn_id : (string) $this->reference;
    }

    public function extraId(): string
    {
        return $this->ad_account_id === mb_substr((string) $this->ad_account_name, 0, 40) ? '' : (string) $this->ad_account_id;
    }

    public static function cardType(string $number): string
    {
        return match (true) {
            str_starts_with($number, '4') => 'Visa',
            (bool) preg_match('/^(5[1-5]|2[2-7])/', $number) => 'Mastercard',
            (bool) preg_match('/^3[47]/', $number) => 'Amex',
            default => 'Card',
        };
    }

    /** Opaque id for a card, so the number never appears in a URL. */
    public static function cardKey(string $number): string
    {
        return hash_hmac('sha256', $number, config('app.key'));
    }

    public function sellTotal(): int
    {
        return Money::cost($this->dollar_cents, $this->sell_rate);
    }

    /** What the supplier is owed for this top-up, in USDT cents, their card fee included. */
    public function buyUsdt(): ?int
    {
        return $this->usdt_rate === null ? null : $this->fundUsdt() + $this->feeUsdt();
    }

    /** The funds alone, before the fee. */
    public function fundUsdt(): ?int
    {
        return $this->usdt_rate === null ? null : intdiv($this->dollar_cents * $this->usdt_rate + 5000, 10000);
    }

    public function feeUsdt(): ?int
    {
        // The fee is a share of the dollars, paid at the same USDT rate as the funds.
        return $this->usdt_rate === null ? null : intdiv($this->feeCents() * $this->usdt_rate + 5000, 10000);
    }

    /** The fee in dollar cents. */
    public function feeCents(): int
    {
        return intdiv($this->dollar_cents * (int) $this->fee_rate + 5000, 10000);
    }

    /** "3%" or "2.5%". */
    public function feePercent(): string
    {
        return rtrim(rtrim(Money::plain((int) $this->fee_rate), '0'), '.') . '%';
    }

    /** "3% = $15.00 (15.45 USDT)". */
    public function feeText(): string
    {
        return $this->feePercent() . ' = ' . Money::usd($this->feeCents())
            . ($this->usdt_rate === null ? '' : ' (' . Money::usdt($this->feeUsdt()) . ')');
    }

    /** Whether the supplier's screens list the fee on its own line. The total always includes it. */
    public function showsFee(): bool
    {
        return $this->fee_rate && ! $this->fee_hidden;
    }

    /** Our cost in poisha. Entries made before USDT rates still have a taka rate. */
    public function buyTotal(): ?int
    {
        if ($this->usdt_rate !== null && $this->usdt_bdt !== null) {
            return Money::cost($this->buyUsdt(), $this->usdt_bdt);
        }

        return $this->usdt_rate === null && $this->buy_rate !== null ? Money::cost($this->dollar_cents, $this->buy_rate) : null;
    }

    /** Top-ups the supplier has not been given a rate for yet. */
    public function scopeAwaitingRate($query)
    {
        return $query->whereNull('usdt_rate')->whereNull('buy_rate')->where('status', '!=', 'refund');
    }

    public function scopeWithoutCost($query)
    {
        return $query->where(fn ($w) => $w
            ->where(fn ($a) => $a->whereNull('usdt_rate')->whereNull('buy_rate'))
            ->orWhere(fn ($b) => $b->whereNotNull('usdt_rate')->whereNull('usdt_bdt')));
    }

    public function maskedCard(): string
    {
        return '•••• ' . $this->card_last4;
    }

    public function fullCard(): string
    {
        $me = auth()->user();
        if ($me?->isAdmin() && ! $me->allows('cards')) {
            return $this->maskedCard();
        }

        return trim(chunk_split($this->card_number, 4, ' '));
    }
}
