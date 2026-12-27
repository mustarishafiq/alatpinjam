<x-layout title="Utama" tab="home">
<x-slot:head><link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}"><script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script></x-slot:head>
@php($me = auth()->user())
<section class="kepala-app">
    <div class="sapa"><div><span>{{ $me->team->name }}</span><strong>Hai {{ $me->name }}</strong></div></div>
    <form action="{{ route('items') }}" class="cari" role="search"><x-ico n="cari" s="21" /><input name="cari" aria-label="Cari alat atau orang" placeholder="Cari alat atau orang"></form>
</section>
<nav class="ikon-grid" aria-label="Pintasan">
    <a href="{{ route('items', ['status' => 'ada']) }}"><i class="hijau"><x-ico n="ambil" s="27" /></i>Ambil</a>
    <a href="{{ route('people.show', $me) }}"><i class="biru"><x-ico n="pulang" s="27" /></i>Pulang</a>
    <a href="{{ route('calendar') }}"><i class="ungu"><x-ico n="kal" s="27" /></i>Tempah</a>
    <a href="{{ route('map') }}"><i class="jingga"><x-ico n="peta" s="27" /></i>Peta</a>
    <a href="{{ route('people') }}"><i class="firus"><x-ico n="orang" s="27" /></i>Orang</a>
    <a href="{{ route('items', ['status' => 'dibaiki']) }}"><i class="merah"><x-ico n="rosak" s="27" /></i>Rosak</a>
    @can('admin')<a href="{{ route('reports') }}"><i class="kuning"><x-ico n="lapor" s="27" /></i>Laporan</a>@else<a href="{{ route('notices') }}"><i class="kuning"><x-ico n="loceng" s="27" /></i>Notis</a>@endcan
    <a href="{{ route('items') }}"><i class="kelabu"><x-ico n="semua" s="27" /></i>Alat</a>
</nav>
@if (! $any)
<section class="kad mula">
    <h2>Mula di sini</h2>
    @can('admin')
    <a class="baris" href="{{ route('places') }}"><i class="bulat hijau">1</i><div class="isi"><strong>Tambah tempat</strong><span>Stor, site atau bengkel</span></div></a>
    <a class="baris" href="{{ route('items.create') }}"><i class="bulat hijau">2</i><div class="isi"><strong>Tambah alat</strong><span>Kod dan tag dibuat sendiri</span></div></a>
    <a class="baris" href="{{ route('people') }}"><i class="bulat hijau">3</i><div class="isi"><strong>Tambah orang</strong><span>Supaya mereka boleh ambil alat</span></div></a>
    @else<p>Admin belum tambah alat.</p>@endcan
</section>
@endif
<div class="papan">
    <section class="kad papan-peta" aria-label="Peta alat"><x-map :map="$map" /></section>
    <section class="kad papan-info"><x-map-info :map="$map" /></section>
    @if ($mine->isNotEmpty())
    <section class="kad papan-aku"><h2>Pada kau</h2>
        @foreach ($mine as $l)
        <div class="baris"><a href="{{ route('items.show', $l->item) }}" aria-label="{{ $l->item->name }}"><x-pic :i="$l->item" s="60" /></a><div class="isi"><strong>{{ $l->item->name }}</strong><b class="{{ $l->isLate() ? 'merah' : 'amber' }}">{{ $l->dueText() }}</b></div><a class="btn utama" href="{{ route('items.show', $l->item) }}#pulang">Pulang</a></div>
        @endforeach
    </section>
    @endif
    @if ($late->isNotEmpty())
    <section class="kad papan-lewat"><h2>Belum dipulangkan</h2>
        @foreach ($late->take(4) as $l)
        <div class="baris"><x-face :u="$l->user" /><div class="isi"><strong>{{ $l->user->name }}, {{ $l->item->name }}</strong><b class="merah">{{ $l->dueText() }}</b></div>
        @if ($l->user_id !== $me->id)<form method="post" action="{{ route('remind', $l->item) }}">@csrf<button class="btn bahaya">Ingatkan</button></form>@endif</div>
        @endforeach
    </section>
    @endif
    @if ($service->isNotEmpty())
    <section class="kad papan-servis"><div class="tajuk-kad"><h2>Servis alat</h2><a href="{{ route('service') }}">Lihat semua</a></div>
        @foreach ($service->take(4) as $p)<x-plan :p="$p" />@endforeach
    </section>
    @endif
    @if ($free->isNotEmpty())
    <section class="papan-ada"><h2>Boleh ambil sekarang</h2>
        <div class="geser">@foreach ($free as $i)<div class="produk"><a href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="84" /><strong>{{ $i->name }}</strong><span>{{ $i->shelf ?: $i->location?->name ?: $i->code }}</span></a><a class="btn lembut" href="{{ route('items.show', $i) }}#ambil" aria-label="Ambil {{ $i->name }}">Ambil</a></div>@endforeach</div>
    </section>
    @endif
    @if ($places->isNotEmpty())
    <section class="papan-tempat"><h2>Ikut tempat</h2>
        <div class="tempat-grid">@foreach ($places as $p)<a href="{{ route('items', ['tempat' => $p->id]) }}">@if ($p->photo)<img src="{{ gambar($p->photo) }}" alt="" loading="lazy">@else<i class="k-{{ $p->kind }}"><x-ico :n="['stor' => 'kotak', 'site' => 'peta', 'bengkel' => 'rosak'][$p->kind]" s="30" /></i>@endif<span><strong>{{ $p->name }}</strong><small>{{ $p->items_count }} alat</small></span></a>@endforeach</div>
    </section>
    @endif
    <section class="kad papan-akt"><div class="tajuk-kad"><h2>Aktiviti</h2><a href="{{ route('feed') }}">Lihat semua</a></div>
        @forelse ($recent as $a)<x-post :a="$a" />@empty<p class="tiada">Belum ada aktiviti.</p>@endforelse
    </section>
    <section class="kad papan-minggu"><div class="tajuk-kad"><h2>Minggu ini</h2><a class="btn utama" href="{{ route('calendar') }}">Tempah alat</a></div>
        @if ($week['rows'])<x-week :week="$week" />@else<p class="tiada">Tak ada alat dipinjam atau ditempah minggu ini.</p>@endif
    </section>
</div>
</x-layout>
