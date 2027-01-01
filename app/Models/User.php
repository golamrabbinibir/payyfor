<?php

namespace App\Models;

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
    protected $attributes = ['role' => 'client', 'must_change_password' => true, 'active' => true, 'can_rate' => false];

    protected $hidden = ['password', 'remember_token', 'treasury_pin', 'bill_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'permissions' => 'array', 'must_change_password' => 'boolean', 'active' => 'boolean', 'can_rate' => 'boolean', 'notified_at' => 'datetime'];
    }

    public static function photoDir(): string
    {
        return public_path(config('app.photo_dir', 'photos'));
    }

    public function photoUrl(): ?string
    {
        return $this->photo && is_file(self::photoDir() . '/' . $this->photo)
            ? asset(config('app.photo_dir', 'photos') . '/' . $this->photo) : null;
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

    public function isOwner(): bool
    {
        return $this->isAdmin() && $this->permissions === null;
    }

    /** Whether this admin-side account may use a part. */
    public function allows(string $part): bool
    {
        return $this->isOwner() || ($this->isAdmin() && in_array($part, $this->permissions ?? [], true));
    }

    /** Where a team member without the dashboard lands. */
    public function firstPage(): ?string
    {
        foreach ([
            'entries' => ['admin.entries.index'], 'clients' => ['admin.users.index', 'client'], 'requests' => ['admin.requests.index'],
            'payments' => ['admin.payments.index'], 'approvals' => ['admin.approvals.index'], 'vendors' => ['admin.users.index', 'vendor'],
            'banks' => ['admin.banks.index'], 'report' => ['admin.report'], 'treasury' => ['admin.treasury'], 'chat' => ['admin.chat.index'],
        ] as $part => $to) {
            if ($this->allows($part)) {
                return route(...$to);
            }
        }

        return null;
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

    /** The word shown on screen for a role: the code says "vendor", people read "supplier". */
    public static function roleWord(string $role): string
    {
        return $role === 'vendor' ? 'supplier' : $role;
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

    public function currency(): string
    {
        return $this->role === 'vendor' ? 'USDT' : 'BDT';
    }

    /** Payments that count against this person's bill, in their own currency. */
    public function ledgerPayments()
    {
        return $this->payments()->where('currency', $this->currency());
    }

    /**
     * Billed, paid and due: poisha for customers, USDT cents for suppliers.
     * Refunded entries and entries without a rate are not billed.
     */
    public function totals(): array
    {
        $vendor = $this->role === 'vendor';
        $billed = 0;
        $dollars = 0;
        $unrated = 0;

        foreach ($this->entries()->where('status', '!=', 'refund')->get(['dollar_cents', 'sell_rate', 'usdt_rate', 'fee_rate']) as $entry) {
            $dollars += $entry->dollar_cents;
            $amount = $vendor ? $entry->buyUsdt() : $entry->sellTotal();
            if ($amount === null) {
                $unrated++;
                continue;
            }
            $billed += $amount;
        }

        $paid = (int) $this->ledgerPayments()->sum('amount');

        return ['dollars' => $dollars, 'billed' => $billed, 'paid' => $paid, 'due' => $billed - $paid, 'unrated' => $unrated];
    }
}
