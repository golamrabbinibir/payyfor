@php use App\Support\Money; @endphp
<h1>My requests</h1>
<div class="card list">
    <h2>My fund requests <button type="button" class="accent small" data-open="requestPopup">+ Request funds</button></h2>
    <div class="table" data-short><table>
        <thead><tr><th>Asked</th><th>Ad account</th><th class="num">Dollars</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($requests as $item)
            <tr>
                <td data-label="Asked">{{ $item->created_at->timezone('Asia/Dhaka')->format('d M, g:i A') }}</td>
                <td data-label="Ad account">{{ $item->ad_account_name }}<small class="mono">{{ $item->ad_account_id }}</small></td>
                <td data-label="Dollars" class="num"><b>{{ Money::usd($item->dollar_cents) }}</b></td>
                <td data-label="Status"><span class="badge {{ ['pending' => 'pending', 'done' => 'done', 'rejected' => 'off'][$item->status] }}">{{ ['pending' => 'waiting', 'done' => 'added', 'rejected' => 'rejected'][$item->status] }}</span>@if ($item->reason)<small>{{ $item->reason }}</small>@endif</td>
            </tr>
        @empty
            <tr><td colspan="4">No requests yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
