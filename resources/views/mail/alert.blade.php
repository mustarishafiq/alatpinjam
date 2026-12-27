<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="color-scheme" content="light"><title>{{ $d['subject'] }}</title></head>
<body style="margin:0;background:#f3f6f4;font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif;color:#17211c">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f4"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px">
<tr><td style="padding:0 4px 14px;font-size:18px;font-weight:700;color:#00613a">{{ config('app.name') }}</td></tr>
<tr><td style="background:#ffffff;border-radius:16px;padding:26px 22px">
<h1 style="margin:0 0 6px;font-size:22px;line-height:1.3">{{ $d['subject'] }}</h1>
<p style="margin:0 0 16px;font-size:16px;line-height:1.5;color:#59645e">{{ __('Hi :person. :d', ['person' => $person->name, 'd' => $d['intro']]) }}</p>
@if ($d['rows'])<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px">
@foreach (array_slice($d['rows'], 0, 20) as [$t, $s, $late])<tr><td style="padding:12px 0;border-top:1px solid #e3e8e5;font-size:16px;line-height:1.45"><strong>{{ $t }}</strong><br><span style="font-size:15px;color:{{ $late ? '#c4122f' : '#59645e' }}">{{ $s }}</span></td></tr>
@endforeach
@if (count($d['rows']) > 20)<tr><td style="padding:12px 0;border-top:1px solid #e3e8e5;font-size:15px;color:#59645e">{{ __('And :n more.', ['n' => count($d['rows']) - 20]) }}</td></tr>@endif
</table>@endif
<a href="{{ $d['url'] }}" style="display:block;background:#00804a;color:#ffffff;text-decoration:none;text-align:center;font-weight:700;font-size:16px;padding:15px 18px;border-radius:12px">{{ $d['button'] }}</a>
</td></tr>
<tr><td style="padding:16px 4px;font-size:13px;line-height:1.5;color:#59645e">{{ __('Sent for :team.', ['team' => $person->team->name]) }} <a href="{{ $stop }}" style="color:#00613a">{{ __('Stop these e-mails') }}</a></td></tr>
</table></td></tr></table>
</body></html>
