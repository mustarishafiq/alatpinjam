<!doctype html>
<html lang="ms"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Label alat</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}"></head>
<body class="label-body">
<div class="label-atas"><a class="bulat" href="{{ route('items') }}" aria-label="Kembali"><x-ico n="kembali" s="24" /></a><h1>{{ $labels->count() }} label</h1><button class="btn utama" onclick="print()">Cetak</button></div>
<div class="label-grid">@foreach ($labels as $l)<div class="label">@if ($l['qr'])<div class="qr">{!! $l['qr'] !!}</div>@endif<div><strong>{{ $l['item']->code }}</strong><span>{{ $l['item']->name }}</span></div></div>@endforeach</div>
</body></html>
