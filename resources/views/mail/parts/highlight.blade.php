<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0">
<tr><td align="center" style="background:#fff5f6;border:1px solid #f6d5dc;border-radius:10px;padding:18px">
    <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#6d6a7c">{{ $label }}</div>
    <div style="font-size:30px;font-weight:bold;line-height:1.35;color:#c3163c">{{ $value }}</div>
    @if (! empty($note))<div style="font-size:13px;color:#6d6a7c">{{ $note }}</div>@endif
</td></tr>
</table>
