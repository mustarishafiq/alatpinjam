@php($prev = $month->copy()->subMonth()->locale('ms'))
@php($next = $month->copy()->addMonth()->locale('ms'))
@php($rm = fn ($n) => 'RM'.number_format($n, fmod($n, 1) ? 2 : 0))
<x-layout title="Laporan bulanan" tab="reports" :back="route('reports')">
<x-slot:actions><button type="button" class="btn utama" onclick="print()"><x-ico n="cetak" s="20" />Cetak</button></x-slot:actions>
<div class="bulanan">
<div class="bulan"><a class="btn putih" href="{{ route('reports.month', ['bulan' => $prev->format('Y-m')]) }}" aria-label="{{ $prev->translatedFormat('F Y') }}">{{ $prev->translatedFormat('M') }}</a>
    <div><strong>{{ $month->locale('ms')->translatedFormat('F Y') }}</strong><span>{{ auth()->user()->team->name }}{{ $month->isSameMonth(today()) ? ', setakat '.tarikh(today()) : '' }}</span></div>
    <a @class(['btn putih', 'mati' => $next->isFuture()]) href="{{ route('reports.month', ['bulan' => $next->format('Y-m')]) }}" aria-label="{{ $next->translatedFormat('F Y') }}">{{ $next->translatedFormat('M') }}</a></div>
<section class="kad ringkas">
    <div><span>Pinjaman</span><strong>{{ $now['loans'] }}</strong><small>{{ $prev->translatedFormat('F') }}: {{ $last['loans'] }}</small></div>
    <div><span>Pulang ikut masa</span><strong>{{ $now['ontime'] === null ? 'Tiada' : $now['ontime'].'%' }}</strong><small>{{ $now['due'] ? ($now['due'] - $now['late'])." daripada {$now['due']}" : 'Belum ada yang perlu pulang' }}</small></div>
    <div><span>Kos servis</span><strong>{{ $rm($now['cost']) }}</strong><small>{{ $prev->translatedFormat('F') }}: {{ $rm($last['cost']) }}</small></div>
    <div><span>Laporan rosak</span><strong>{{ $now['broken'] }}</strong><small>{{ $prev->translatedFormat('F') }}: {{ $last['broken'] }}</small></div>
</section>
<div class="lajur dua-kad">
<section class="kad"><h2>Siapa pulang lewat</h2>
@forelse ($people as $p)<a class="baris" href="{{ route('people.show', $p->user) }}"><x-face :u="$p->user" /><div class="isi"><strong>{{ $p->user->name }}</strong><span>Lewat {{ $p->late }} daripada {{ $p->due }} kali</span><b class="{{ $p->open ? 'merah' : 'amber' }}">{{ $p->open ? "Belum pulang, lewat {$p->worst} hari" : "Paling lama {$p->worst} hari" }}</b></div></a>
@empty<p class="tiada">{{ $now['due'] ? 'Semua pulang ikut masa.' : 'Belum ada alat yang perlu dipulangkan.' }}</p>@endforelse</section>
<section class="kad"><h2>Alat yang patut diganti</h2>
@forelse ($replace as $r)<a class="baris" href="{{ route('items.show', $r->item) }}"><x-pic :i="$r->item" s="52" /><div class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong>@if ($r->share !== null)<span>Servis {{ $rm($r->cost) }}, harga beli {{ $rm($r->item->price) }}</span>@elseif ($r->cost > 0)<span>Servis {{ $rm($r->cost) }}, harga beli belum diisi</span>@endif
<b class="{{ $r->share >= 1 ? 'merah' : 'amber' }}">{{ implode(', ', array_filter([$r->share !== null && $r->share >= App\Support\Monthly::REPLACE_AT ? round($r->share * 100).'% daripada harga' : null, $r->broken ? "rosak {$r->broken} kali" : null])) }}</b></div></a>
@empty<p class="tiada">Tak ada buat masa ni.</p>@endforelse
<p class="petua">Ikut 12 bulan: kos servis dah separuh harga beli, atau rosak {{ App\Support\Monthly::BROKEN_AT }} kali. @if ($noprice) {{ $noprice }} alat belum ada harga beli.@endif</p></section>
<section class="kad"><h2>Kos servis ikut alat</h2>@php($max = max(1, $costs->max('cost')))
@forelse ($costs->take(10) as $r)<a class="ukur" href="{{ route('items.show', $r->item) }}"><span>{{ $r->item->name }} <small>{{ $r->item->code }}</small></span><b>{{ $rm($r->cost) }}</b><i style="width: {{ round($r->cost / $max * 100) }}%"></i></a>
@empty<p class="tiada">Tak ada kos servis bulan ni.</p>@endforelse
@if ($costs->count() > 10)<p class="petua">Dan {{ $costs->count() - 10 }} alat lagi, {{ $rm($costs->slice(10)->sum('cost')) }}.</p>@endif</section>
<section class="kad"><h2>Paling kerap dipinjam</h2>@php($max = max(1, $used->max('n')))
@forelse ($used as $r)<a class="ukur" href="{{ route('items.show', $r->item) }}"><span>{{ $r->item->name }} <small>{{ $r->item->code }}</small></span><b>{{ $r->n }} kali</b><i style="width: {{ round($r->n / $max * 100) }}%"></i></a>
@empty<p class="tiada">Tak ada pinjaman bulan ni.</p>@endforelse</section>
</div>
</div>
</x-layout>
