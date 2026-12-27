@php($g = fn ($k) => $groups->get($k) ?? collect())
@php($miss = $g('missing'))
@php($value = $miss->sum(fn ($r) => (float) $r->item->price))
@php($blank = $miss->filter(fn ($r) => $r->item->price === null)->count())
<x-layout title="Keputusan audit" tab="audit" :back="route('audit')">
<x-slot:actions><button type="button" class="btn utama" onclick="print()"><x-ico n="cetak" s="20" />Cetak</button></x-slot:actions>
<div class="bulanan">
<div class="audit-tajuk"><x-face :u="$audit->user" s="50" /><div><strong>{{ $audit->place }}</strong><span>{{ bila($audit->closed_at) }}, oleh {{ $audit->user->name }}</span></div></div>
<section class="kad ringkas">
    <div><span>Dijumpai</span><strong>{{ $rows->where('expected', true)->where('result', 'found')->count() }}</strong><small>daripada {{ $rows->where('expected', true)->count() }} alat</small></div>
    <div><span>Tak dijumpai</span><strong class="{{ $miss->count() ? 'merah' : '' }}">{{ $miss->count() }}</strong><small>{{ $miss->count() ? 'alat' : 'Semua lengkap' }}</small></div>
    <div><span>Nilai tak dijumpai</span><strong>RM{{ number_format($value, fmod($value, 1) ? 2 : 0) }}</strong><small>{{ $blank ? "$blank tiada harga beli" : 'ikut harga beli' }}</small></div>
    <div><span>Salah tempat</span><strong>{{ $g('extra')->count() }}</strong><small>alat</small></div>
</section>
<div class="lajur dua-kad">
@foreach (['missing' => 'Tak dijumpai', 'extra' => 'Salah tempat', 'out' => 'Masih dipinjam', 'moved' => 'Bergerak semasa audit', 'found' => 'Dijumpai'] as $k => $t)
@if ($g($k)->isNotEmpty())<section class="kad"><h2>{{ $t }}</h2>@foreach ($g($k) as $r)<a class="baris" href="{{ route('items.show', $r->item) }}"><x-pic :i="$r->item" s="44" /><div class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong>@if ($r->was)<span>{{ $r->was }}</span>@endif @if ($k === 'missing')<b class="{{ $r->item->lost_at ? 'merah' : 'hijau' }}">{{ $r->item->lost_at ? 'Masih hilang' : 'Tak ditanda hilang' }}</b>@endif</div></a>@endforeach</section>@endif
@endforeach
</div></div>
</x-layout>
