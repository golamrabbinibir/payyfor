{{-- $rows: label => value --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:18px 0 0;background:#f2f8f1;border:1px solid #e2ecdf">
@foreach (array_filter($rows, fn ($value) => $value !== null) as $key => $value)
    <tr>
        <td style="padding:12px 16px;border-bottom:1px solid #e2ecdf;font-size:13px;color:#6b7568">{{ $key }}</td>
        <td align="right" style="padding:12px 16px;border-bottom:1px solid #e2ecdf;font-size:14px;font-weight:600;color:#151a14;word-break:break-word">{{ $value }}</td>
    </tr>
@endforeach
</table>
