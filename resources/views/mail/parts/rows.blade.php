{{-- $rows: label => value --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:6px 0">
@foreach ($rows as $label => $value)
    <tr>
        <td style="padding:10px 0;border-bottom:1px solid #eeedf4;font-size:14px;color:#6d6a7c">{{ $label }}</td>
        <td align="right" style="padding:10px 0;border-bottom:1px solid #eeedf4;font-size:14px;font-weight:600;color:#1b1830;word-break:break-word">{{ $value }}</td>
    </tr>
@endforeach
</table>
