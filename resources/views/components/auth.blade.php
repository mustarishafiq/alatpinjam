@props(['title', 'sub' => null])
<x-layout :title="$title" :bare="true">
<div class="pintu">
    <div class="pintu-gambar">
        <picture><source media="(min-width: 900px)" srcset="{{ asset('img/serah.webp') }}"><img src="{{ asset('img/serah-kecil.webp') }}" alt="{{ __('Two workers handing over a drill in a store') }}"></picture>
        <div class="pintu-kad" aria-hidden="true"><img src="{{ asset('img/alat/drill.webp') }}" alt=""><span><strong>{{ __('The drill changed hands') }}</strong><span>{{ __('Now with Ali, due Friday') }}</span></span><i><x-ico n="ok" s="20" w="3" /></i></div>
    </div>
    <div class="pintu-borang">
        <a class="jenama" href="{{ route('login') }}"><img src="{{ asset('img/ikon.svg') }}" alt="">{{ config('app.name') }}</a>
        <h1>{{ $title }}</h1>
        @if ($sub)<p class="pintu-sub">{{ $sub }}</p>@endif
        {{ $slot }}
        <x-lang />
    </div>
</div>
</x-layout>
