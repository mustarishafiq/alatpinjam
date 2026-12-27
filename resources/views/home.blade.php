<x-layout title="{{ __('Home') }}" tab="home">
<x-slot:head><link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}"><script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script></x-slot:head>
@php($me = auth()->user())
@php($out = $map['pins']->concat($map['lost'])->pluck('loan')->sortBy('due_on')->values())
@php($lateN = $out->filter(fn ($l) => $l->isLate())->count())
<section class="kepala-app">
    <div class="sapa"><span>{{ $me->team->name }}</span><strong>{{ __('Hi :me', ['me' => $me->name]) }}</strong></div>
    @if ($any)<div class="ringkas-besar"><div><h1>{{ $out->isEmpty() ? __('All tools are in') : trans_choice(':n tool out|:n tools out', $out->count(), ['n' => $out->count()]).', '.($lateN ? trans_choice(':n is late|:n are late', $lateN, ['n' => $lateN]) : __('none late')) }}</h1><p>{{ trans_choice(':n tool is ready to borrow|:n tools are ready to borrow', $ready, ['n' => $ready]) }}</p></div>
    @if ($out->isNotEmpty())<div class="muka-ramai">@foreach ($out->unique('user_id')->take(6) as $l)<a href="{{ route('people.show', $l->user_id) }}" aria-label="{{ $l->user->name }}, {{ $l->dueText() }}" @class(['lewat' => $l->isLate()])><x-face :u="$l->user" s="50" /></a>@endforeach @if (($n = $out->unique('user_id')->count() - 6) > 0)<a href="{{ route('people') }}" class="lagi" aria-label="{{ __('People') }}">+{{ $n }}</a>@endif</div>@endif</div>@endif
</section>
<div class="papan">
    <section class="kad papan-peta" aria-label="{{ __('Tool map') }}"><x-map :map="$map" /><div class="peta-info"><x-map-info :map="$map" :open="false" /></div></section>
    <div class="papan-kanan">
    @if ($teruk = $l = $late->first())@php($own = $l->user_id === $me->id)
    <section class="papan-lewat"><a class="lewat-atas" href="{{ route('items.show', $l->item) }}"><x-pic :i="$l->item" s="96" /><span><small>{{ __('Not returned yet') }}</small><strong>{{ $own ? __('You still have the :item', ['item' => $l->item->name]) : __(':user still has the :item', ['user' => $l->user->name, 'item' => $l->item->name]) }}</strong><span class="lewat-siapa"><x-face :u="$l->user" s="34" /><span><b>{{ $l->dueText() }}</b>{{ $l->location ? ', '.$l->location->name : '' }}</span></span></span></a>
        <div class="dua">@if ($own)<a class="btn utama" href="{{ route('items.show', $l->item) }}#return"><x-ico n="pulang" s="20" />{{ __('Return') }}</a>@else @if ($l->user->phone)<a class="btn putih" href="tel:{{ preg_replace('/[^0-9+]/', '', $l->user->phone) }}"><x-ico n="tel" s="20" />{{ __('Phone') }}</a>@endif<form method="post" action="{{ route('remind', $l->item) }}">@csrf<button class="btn bahaya"><x-ico n="loceng" s="20" />{{ __('Remind') }}</button></form>@endif</div>
        @foreach ($late->slice(1, 3) as $l)
        <div class="baris"><x-face :u="$l->user" /><div class="isi"><strong>{{ $l->user->name }}, {{ $l->item->name }}</strong><b class="merah">{{ $l->dueText() }}</b></div>
        @if ($l->user_id !== $me->id)<form method="post" action="{{ route('remind', $l->item) }}">@csrf<button class="btn putih">{{ __('Remind') }}</button></form>@endif</div>
        @endforeach
        @if ($late->count() > 4)<a class="lewat-semua" href="{{ route('items', ['status' => 'late']) }}">{{ __('See all') }}</a>@endif
    </section>
    @endif
    <nav class="ikon-grid" aria-label="{{ __('Shortcuts') }}">
        <a href="{{ route('items', ['status' => 'available']) }}"><i class="hijau"><x-ico n="ambil" s="27" /></i>{{ __('Borrow') }}</a>
        <a href="{{ route('people.show', $me) }}"><i class="biru"><x-ico n="pulang" s="27" /></i>{{ __('Return') }}</a>
        <a href="{{ route('calendar') }}"><i class="ungu"><x-ico n="kal" s="27" /></i>{{ __('Book') }}</a>
        <a href="{{ route('map') }}"><i class="jingga"><x-ico n="peta" s="27" /></i>{{ __('Map') }}</a>
        <a href="{{ route('people') }}"><i class="firus"><x-ico n="orang" s="27" /></i>{{ __('People') }}</a>
        <a href="{{ route('items', ['status' => 'repair']) }}"><i class="merah"><x-ico n="rosak" s="27" /></i>{{ __('Broken') }}</a>
        @can('admin')<a href="{{ route('reports') }}"><i class="kuning"><x-ico n="lapor" s="27" /></i>{{ __('Reports') }}</a>@else<a href="{{ route('notices') }}"><i class="kuning"><x-ico n="loceng" s="27" /></i>{{ __('Notices') }}</a>@endcan
        <a href="{{ route('items') }}"><i class="kelabu"><x-ico n="semua" s="27" /></i>{{ __('Tools') }}</a>
    </nav>
@if (! $any)
<section class="kad mula">
    <h2>{{ __('Start here') }}</h2>
    @can('admin')
    <a class="baris" href="{{ route('places') }}"><i class="bulat hijau">1</i><div class="isi"><strong>{{ __('Add place') }}</strong><span>{{ __('A store, site or workshop') }}</span></div></a>
    <a class="baris" href="{{ route('items.create') }}"><i class="bulat hijau">2</i><div class="isi"><strong>{{ __('Add tool') }}</strong><span>{{ __('Codes and tags are made for you') }}</span></div></a>
    <a class="baris" href="{{ route('people') }}"><i class="bulat hijau">3</i><div class="isi"><strong>{{ __('Add people') }}</strong><span>{{ __('So they can borrow tools') }}</span></div></a>
    @else<p>{{ __('The admin has not added any tools yet.') }}</p>@endcan
</section>
@endif
    @php($aku = $mine->reject(fn ($l) => $l->id === $teruk?->id))
    @if ($aku->isNotEmpty())
    <section class="kad papan-aku"><h2>{{ __('With you') }}</h2>
        @foreach ($aku as $l)
        <div class="baris"><a href="{{ route('items.show', $l->item) }}" aria-label="{{ $l->item->name }}"><x-pic :i="$l->item" s="72" /></a><div class="isi"><strong>{{ $l->item->name }}</strong><b class="{{ $l->isLate() ? 'merah' : 'amber' }}">{{ $l->dueText() }}</b></div><a class="btn utama" href="{{ route('items.show', $l->item) }}#return">{{ __('Return') }}</a></div>
        @endforeach
    </section>
    @endif
    @if ($service->isNotEmpty())
    <section class="kad papan-servis"><div class="tajuk-kad"><h2>{{ __('Tool service') }}</h2><a href="{{ route('service') }}">{{ __('See all') }}</a></div>
        @foreach ($service->take(4) as $p)<x-plan :p="$p" />@endforeach
    </section>
    @endif
    </div>
    @if ($out->isNotEmpty())
    <section class="papan-luar"><div class="tajuk-kad"><h2>{{ __('Out now') }}</h2><a href="{{ route('items', ['status' => 'on-loan']) }}">{{ __('See all') }}</a></div>
        <div class="alat-grid sebaris">@foreach ($map['pins']->concat($map['lost'])->sortBy(fn ($p) => $p['loan']->due_on)->take(6) as $p)<x-tool-card :i="$p['item']" :loan="$p['loan']" />@endforeach</div>
    </section>
    @endif
    @if ($free->isNotEmpty())
    <section class="papan-ada"><h2>{{ __('Ready to borrow') }}</h2>
        <div class="geser">@foreach ($free as $i)<div class="produk"><a href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="84" /><strong>{{ $i->name }}</strong><span>{{ $i->shelf ?: $i->location?->name ?: $i->code }}</span></a><a class="btn lembut" href="{{ route('items.show', $i) }}#borrow" aria-label="{{ __('Borrow :i', ['i' => $i->name]) }}">{{ __('Borrow') }}</a></div>@endforeach</div>
    </section>
    @endif
    @if ($places->isNotEmpty())
    <section class="papan-tempat"><h2>{{ __('By place') }}</h2>
        <div class="tempat-grid">@foreach ($places as $p)<a href="{{ route('items', ['place' => $p->id]) }}">@if ($p->photo)<img src="{{ gambar($p->photo) }}" alt="" loading="lazy">@else<i class="k-{{ $p->kind }}"><x-ico :n="['stor' => 'kotak', 'site' => 'peta', 'bengkel' => 'rosak'][$p->kind]" s="30" /></i>@endif<span><strong>{{ $p->name }}</strong><small>{{ trans_choice(':n tool|:n tools', $p->items_count, ['n' => $p->items_count]) }}</small></span></a>@endforeach</div>
    </section>
    @endif
    <section class="kad papan-akt"><div class="tajuk-kad"><h2>{{ __('Activity') }}</h2><a href="{{ route('feed') }}">{{ __('See all') }}</a></div>
        @forelse ($recent as $a)<x-post :a="$a" />@empty<p class="tiada">{{ __('No activity yet.') }}</p>@endforelse
    </section>
    <section class="kad papan-minggu"><div class="tajuk-kad"><h2>{{ __('This week') }}</h2><a class="btn utama" href="{{ route('calendar') }}">{{ __('Book tools') }}</a></div>
        @if ($week['rows'])<x-week :week="$week" />@else<p class="tiada">{{ __('No tools are borrowed or booked this week.') }}</p>@endif
    </section>
</div>
</x-layout>
