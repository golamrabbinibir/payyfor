{{-- $rows: label => value --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:18px 0 0;background:#f8f3f1;border:1px solid #ece3df">
@foreach (array_filter($rows, fn ($value) => $value !== null) as $key => $value)
    <tr>
        <td style="padding:12px 16px;border-bottom:1px solid #ece3df;font-size:13px;color:#756c68">{{ $key }}</td>
        <td align="right" style="padding:12px 16px;border-bottom:1px solid #ece3df;font-size:14px;font-weight:600;color:#1a1614;word-break:break-word">{{ $value }}</td>
    </tr>
@endforeach
</table>
