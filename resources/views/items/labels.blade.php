<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('Tool labels') }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}"></head>
<body class="label-body">
<div class="label-atas"><a class="bulat" href="{{ $back ?? route('items') }}" aria-label="{{ __('Back') }}"><x-ico n="kembali" s="24" /></a><h1>{{ trans_choice(':n label|:n labels', $labels->count(), ['n' => $labels->count()]) }}</h1><button class="btn utama" onclick="print()">{{ __('Print') }}</button></div>
<div class="label-grid">@foreach ($labels as $l)<div class="label">@if ($l['qr'])<div class="qr">{!! $l['qr'] !!}</div>@endif<div><strong>{{ $l['code'] }}</strong><span>{{ $l['name'] }}</span></div></div>@endforeach</div>
</body></html>
