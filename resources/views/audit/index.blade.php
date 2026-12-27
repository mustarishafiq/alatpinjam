<x-layout title="Audit stok" tab="audit" :back="route('account')">
<div class="sempit">
<section class="kad"><h2>Kira alat di mana?</h2><p class="petua">Scan alat satu-satu, dan sistem tunjuk apa yang hilang atau salah tempat.</p><div class="senarai">
@forelse ($places as $p)@php($o = $open[$p->id] ?? null)<div class="baris">@if ($p->photo)<img class="tempat-kecil" src="{{ gambar($p->photo) }}" alt="" loading="lazy">@else<i class="bulat hijau"><x-ico n="peta" /></i>@endif<div class="isi"><strong>{{ $p->name }}</strong><span>{{ $o ? "{$o->found} daripada {$o->total} dah dikira" : "{$p->items_count} alat".(isset($last[$p->id]) ? ', audit terakhir '.tarikh(Illuminate\Support\Carbon::parse($last[$p->id])) : ', belum pernah diaudit') }}</span></div>
@if ($o)<a class="btn utama" href="{{ route('audit.show', $o) }}">Sambung</a>@else<form method="post" action="{{ route('audit.start') }}">@csrf<input type="hidden" name="location_id" value="{{ $p->id }}"><button class="btn lembut" aria-label="Mula audit {{ $p->name }}">Mula</button></form>@endif</div>
@empty<p class="tiada">Tambah tempat dulu, kemudian baru boleh audit.</p>@endforelse</div></section>
@if ($past->isNotEmpty())<section class="kad"><h2>Audit lepas</h2><div class="senarai">@foreach ($past as $a)<a class="baris" href="{{ route('audit.show', $a) }}"><x-face :u="$a->user" /><div class="isi"><strong>{{ $a->place }}</strong><span>{{ bila($a->closed_at) }}</span><b class="{{ $a->missing ? 'merah' : 'hijau' }}">{{ $a->missing ? "{$a->missing} tak dijumpai" : 'Tak ada yang hilang' }}</b></div><span class="kos">{{ $a->found }}/{{ $a->total }}</span></a>@endforeach</div>{{ $past->links('pager') }}</section>@endif
</div>
</x-layout>
