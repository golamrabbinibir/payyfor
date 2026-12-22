<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'company', 'must_change_password', 'active', 'note'];

    // New models carry the same defaults as the table, before being reloaded.
    protected $attributes = ['role' => 'client', 'must_change_password' => true, 'active' => true];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'must_change_password' => 'boolean', 'active' => 'boolean'];
    }

    /** The sign-in page that belongs to this kind of account. */
    public function loginUrl(): string
    {
        return route(match ($this->role) {
            'admin' => 'admin.login',
            'vendor' => 'vendor.login',
            default => 'login',
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Vendors added without an email get a placeholder address and cannot log in. */
    public function hasLogin(): bool
    {
        return ! str_ends_with($this->email, '@no-login.invalid');
    }

    public function initials(): string
    {
        return mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($this->name)), 0, 2))));
    }

    public function code(): string
    {
        return ($this->role === 'vendor' ? 'VN-' : 'CL-') . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function entries()
    {
        return $this->hasMany(Entry::class, $this->role === 'vendor' ? 'vendor_id' : 'client_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /** Billed, paid and due in poisha. Refunded entries and entries without a rate are not billed. */
    public function totals(): array
    {
        $column = $this->role === 'vendor' ? 'buy_rate' : 'sell_rate';
        $billed = 0;
        $dollars = 0;
        $unrated = 0;

        foreach ($this->entries()->where('status', '!=', 'refund')->get(['dollar_cents', $column]) as $entry) {
            $dollars += $entry->dollar_cents;
            if ($entry->{$column} === null) {
                $unrated++;
                continue;
            }
            $billed += Money::cost($entry->dollar_cents, $entry->{$column});
        }

        $paid = (int) $this->payments()->sum('amount');

        return ['dollars' => $dollars, 'billed' => $billed, 'paid' => $paid, 'due' => $billed - $paid, 'unrated' => $unrated];
    }
}
