@props(['title', 'tab' => null, 'back' => null, 'bare' => false])
@php($me = auth()->user())
<!doctype html>
<html lang="ms">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#00804a">
<title>{{ $title }} | {{ config('app.name') }}</title>
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="icon" href="{{ asset('img/ikon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('img/ikon-192.png') }}">
<link rel="preload" href="{{ asset('font/jakarta.woff2') }}" as="font" type="font/woff2" crossorigin>
{{ $head ?? '' }}
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body @class(['bare' => $bare, 'tab-'.$tab])>
@unless ($bare)
@php($unread = $me->notices()->whereNull('read_at')->count())
<header class="atas">
    <nav aria-label="Menu utama">
        @foreach (['home' => 'Utama', 'map' => 'Peta', 'calendar' => 'Tempah', 'feed' => 'Aktiviti', 'items' => 'Alat', 'people' => 'Orang'] as $r => $n)
        <a href="{{ route($r) }}" @if($tab === $r) aria-current="page" @endif>{{ $n }}</a>
        @endforeach
        @can('admin')<a href="{{ route('places') }}" @if($tab === 'places') aria-current="page" @endif>Tempat</a><a href="{{ route('service') }}" @if($tab === 'service') aria-current="page" @endif>Servis</a><a href="{{ route('reports') }}" @if($tab === 'reports') aria-current="page" @endif>Laporan</a>@endcan
    </nav>
    <form action="{{ route('items') }}" class="cari" role="search"><x-ico n="cari" s="20" /><input name="cari" aria-label="Cari alat atau orang" placeholder="Cari alat atau orang" value="{{ $tab === 'items' ? request('cari') : '' }}"></form>
    <a class="btn putih" href="{{ route('scan') }}"><x-ico n="scan" s="20" />Scan</a>
    <a class="loceng" href="{{ route('notices') }}" aria-label="Notis{{ $unread ? ", $unread belum dibaca" : '' }}"><x-ico n="loceng" s="24" />@if ($unread)<b>{{ min($unread, 99) }}</b>@endif</a>
    <a href="{{ route('account') }}" aria-label="Akaun"><x-face :u="$me" s="42" /></a>
</header>
@if ($tab !== 'home' && $tab !== 'map')
<div class="tajuk">
    @if ($back)<a class="bulat" href="{{ $back }}" aria-label="Kembali"><x-ico n="kembali" s="24" /></a>@endif
    <h1>{{ $title }}</h1>
    {{ $actions ?? '' }}
</div>
@endif
@endunless
@if (session('ok') || $errors->any())
<div class="mesej {{ $errors->any() ? 'salah' : '' }}" role="{{ $errors->any() ? 'alert' : 'status' }}">
    <x-ico :n="$errors->any() ? 'rosak' : 'ok'" /><div>@if ($errors->any())@foreach (array_unique($errors->all()) as $e)<p>{{ $e }}</p>@endforeach @else<p>{{ session('ok') }}</p>@endif</div>
    <button type="button" class="bulat" data-dismiss aria-label="Tutup mesej"><x-ico n="silang" s="18" /></button>
</div>
@endif
<main>{{ $slot }}</main>
@unless ($bare)
<nav class="bawah" aria-label="Tab">
    <a href="{{ route('home') }}" @if($tab === 'home') aria-current="page" @endif><x-ico n="utama" s="23" />Utama</a>
    <a href="{{ route('map') }}" @if($tab === 'map') aria-current="page" @endif><x-ico n="peta" s="23" />Peta</a>
    <a href="{{ route('scan') }}" class="scan" @if($tab === 'scan') aria-current="page" @endif><span><x-ico n="scan" s="26" /></span>Scan</a>
    <a href="{{ route('calendar') }}" @if($tab === 'calendar') aria-current="page" @endif><x-ico n="kal" s="23" />Tempah</a>
    <a href="{{ route('feed') }}" @if($tab === 'feed') aria-current="page" @endif><x-ico n="akt" s="23" />Aktiviti</a>
</nav>
@endunless
</body>
</html>
