@props(['h', 'p'])
<!doctype html><html lang="ms"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $h }}</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head><body class="bare"><main class="ralat"><h1>{{ $h }}</h1><p>{{ $p }}</p><a class="btn utama" href="{{ url('/') }}">Ke halaman utama</a></main></body></html>
