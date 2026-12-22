@php use App\Support\Money; @endphp
<div class="table">
    <table>
        <thead>
        <tr>
            <th>Date / Ref</th><th>Ad account</th><th>Client</th><th>Vendor</th><th>Card</th>
            <th class="num">Dollars</th><th class="num">Sell</th><th>Buy rate</th><th>Status</th><th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($entries as $entry)
            <tr>
                <td>{{ $entry->entry_date->format('d M Y') }}<small class="mono">{{ $entry->reference }}</small></td>
                <td>{{ $entry->ad_account_name }}<small>{{ $entry->ad_account_id }}</small></td>
                <td><a href="{{ route('admin.users.show', $entry->client) }}">{{ $entry->client->name }}</a></td>
                <td><a href="{{ route('admin.users.show', $entry->vendor) }}">{{ $entry->vendor->name }}</a></td>
                <td class="mono">{{ $entry->fullCard() }}</td>
                <td class="num">{{ Money::usd($entry->dollar_cents) }}</td>
                <td class="num">{{ Money::taka($entry->sellTotal()) }}<small>@ {{ Money::plain($entry->sell_rate) }}</small></td>
                <td>
                    <form method="post" action="{{ route('admin.entries.rate', $entry) }}">
                        @csrf @method('patch')
                        <input name="buy_rate" value="{{ Money::plain($entry->buy_rate) }}" placeholder="later" inputmode="decimal">
                        <button class="light">Save</button>
                    </form>
                </td>
                <td><span class="badge {{ $entry->status }}">{{ $entry->status }}</span></td>
                <td>
                    <a href="{{ route('admin.entries.edit', $entry) }}">Edit</a>
                    <form class="inline" method="post" action="{{ route('admin.entries.destroy', $entry) }}" onsubmit="return confirm('Delete this sale?')">
                        @csrf @method('delete')<button class="danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="10">No sales yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
