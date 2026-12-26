<?php

namespace App\Models;

use App\Support\Billing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Chosen top-ups billed together, plus whatever was still owed from before.
 * Payments are not stored here: they are read live from the account. client_id is
 * the customer, or the supplier for a supplier's bill (amounts then in USDT).
 */
class ClientBill extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'created_by' => 'integer', 'items' => 'array'];
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /** The top-ups this bill was made for, without what was carried over. */
    public function newIds(): array
    {
        return array_values(array_column(array_filter($this->items, fn (array $i) => $i['carried'] === null), 'id'));
    }

    public function number(): string
    {
        return 'BL-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * ['new' => rows, 'previous' => rows, 'total', 'paid', 'due'] in poisha or USDT cents.
     * A row is ['entry', 'amount', 'paid', 'due']. Deleted and refunded top-ups drop out.
     *
     * @param  Collection|null  $bills  the customer's Billing::bills(), when already worked out
     */
    public function summary(?Collection $bills = null): array
    {
        $bills = ($bills ?? Billing::bills($this->client))->keyBy(fn (array $b) => $b['entry']->id);
        $new = [];
        $previous = [];
        foreach ($this->items as $item) {
            if (! $bill = $bills->get($item['id'])) {
                continue;
            }
            $amount = $item['carried'] === null ? $bill['total'] : max($item['carried'], $bill['due']);
            $row = ['entry' => $bill['entry'], 'amount' => $amount, 'paid' => $amount - $bill['due'], 'due' => $bill['due'], 'total' => $bill['total'], 'history' => $bill['history']];
            $item['carried'] === null ? $new[] = $row : $previous[] = $row;
        }
        $all = collect($new)->concat($previous);

        return [
            'new' => collect($new),
            'previous' => collect($previous),
            'total' => (int) $all->sum('amount'),
            'paid' => (int) $all->sum('paid'),
            'due' => (int) $all->sum('due'),
        ];
    }
}
