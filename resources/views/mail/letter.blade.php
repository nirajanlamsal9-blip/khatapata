{{-- Tables and inline styles, because mail apps ignore the rest. --}}
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="color-scheme" content="light"></head>
<body style="margin:0;background:#f3eaf6;font-family:-apple-system,'Segoe UI',Roboto,'Noto Sans Devanagari',Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3eaf6"><tr><td align="center" style="padding:28px 14px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e3d2e8;border-radius:18px;overflow:hidden">
<tr><td style="background:#3d1648;padding:18px 28px"><table role="presentation" cellpadding="0" cellspacing="0"><tr>
<td><img src="{{ $message->embed(resource_path('views/mail/logo.png')) }}" width="40" height="40" alt="" style="display:block;border-radius:10px"></td>
<td style="padding-left:12px;color:#ffffff;font-size:19px;font-weight:700">Khatapataapp</td></tr></table></td></tr>
<tr><td style="padding:30px 28px 18px"><h1 style="margin:0 0 16px;font-size:23px;line-height:1.25;color:#2a1231">{{ $title }}</h1>
@foreach ($paras as $text)
<p style="margin:0 0 14px;font-size:16px;line-height:1.55;color:#4b3653">{{ $text }}</p>
@endforeach
@if ($code)
<p style="margin:20px 0;padding:18px;text-align:center;background:#f6edf8;border:1px solid #dcc3e4;border-radius:14px;font-size:34px;font-weight:700;letter-spacing:9px;color:#54205f">{{ $code }}</p>
@endif
@if ($list)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:4px 0 18px">
@foreach ($list as [$head, $text])
<tr><td style="padding:11px 0;border-top:1px solid #eee1f1;font-size:15px;line-height:1.45;color:#4b3653"><strong style="color:#2a1231">{{ $head }}</strong><br>{{ $text }}</td></tr>
@endforeach
</table>
@endif
@if ($button)
<p style="margin:22px 0"><a href="{{ $button[1] }}" style="display:inline-block;background:#6e2c7a;color:#ffffff;text-decoration:none;font-weight:600;font-size:16px;padding:12px 24px;border-radius:10px">{{ $button[0] }}</a></p>
@endif
@foreach ($after as $text)
<p style="margin:0 0 14px;font-size:16px;line-height:1.55;color:#4b3653">{{ $text }}</p>
@endforeach
</td></tr>
<tr><td style="padding:14px 28px 22px;border-top:1px solid #eee1f1;font-size:13px;line-height:1.5;color:#75607c">Sent by Khatapataapp, {{ $origin }}@if ($support)<br>Questions? {{ $support }}@endif</td></tr>
</table></td></tr></table></body></html>
