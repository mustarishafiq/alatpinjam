@props(['title', 'sub' => null])
<x-layout :title="$title" :bare="true">
<div class="masuk-skrin"><div class="masuk-kiri"><strong>{{ config('app.name') }}</strong><img src="{{ asset('img/alat/hammer.webp') }}" alt=""><p>Tahu siapa pegang, di mana, dan bila pulang.</p></div><div class="masuk-kanan"><h1>{{ $title }}</h1>@if ($sub)<p>{{ $sub }}</p>@endif{{ $slot }}</div></div>
</x-layout>
