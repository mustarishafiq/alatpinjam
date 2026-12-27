<x-layout title="{{ __('Map') }}" tab="map">
<x-slot:head><link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}"><script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script></x-slot:head>
<h1 class="sr">{{ __('Tool map') }}</h1>
<div class="skrin-peta">
    <x-map :map="$map" />
    <section class="lembar" aria-live="polite">
        <x-map-info :map="$map" />
        @if ($all = $map['pins']->concat($map['lost'])->sortBy(fn ($p) => $p['loan']->due_on))
        <div class="semua-pin"><h2>{{ __('On loan now') }}</h2>@foreach ($all as $p)<button type="button" class="baris" data-show="{{ $p['id'] }}"><x-face :u="$p['loan']->user" /><span class="isi"><strong>{{ __(':name with :user', ['name' => $p['item']->name, 'user' => $p['loan']->user->name]) }}</strong><b class="{{ $p['loan']->isLate() ? 'merah' : 'hijau' }}">{{ $p['loan']->dueText() }}</b></span></button>@endforeach</div>
        @endif
        @if ($map['lost']->isNotEmpty())<details class="tanpa"><summary>{{ trans_choice(':n tool has no location yet|:n tools have no location yet', $map['lost']->count(), ['n' => $map['lost']->count()]) }}</summary>@foreach ($map['lost'] as $p)<button type="button" class="baris" data-show="{{ $p['id'] }}"><x-face :u="$p['loan']->user" s="36" /><span class="isi"><strong>{{ $p['item']->name }}</strong><span>{{ $p['loan']->user->name }}</span></span></button>@endforeach</details>@endif
    </section>
</div>
</x-layout>
