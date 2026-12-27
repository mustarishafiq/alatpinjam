<x-layout title="Laporan" tab="reports" :back="route('home')">
<x-slot:actions><a class="btn lembut" href="{{ route('reports.csv') }}">Muat turun CSV</a></x-slot:actions>
<section class="kad angka"><div><strong>{{ $total }}</strong>alat</div><div><strong>{{ $out }}</strong>dipinjam</div><div><strong class="{{ $lateN ? 'merah' : '' }}">{{ $lateN }}</strong>lewat</div><div><strong>{{ $repair }}</strong>dibaiki</div></section>
<a class="kad baris pintas" href="{{ route('reports.month') }}"><i class="bulat hijau"><x-ico n="lapor" /></i><div class="isi"><strong>Laporan bulanan</strong><span>Lewat, kos servis dan alat yang patut diganti</span></div><x-ico n="depan" /></a>
<div class="lajur">
<section class="kad"><h2>Lewat pulang</h2>@forelse ($late as $l)<a class="baris" href="{{ route('items.show', $l->item) }}"><x-face :u="$l->user" /><div class="isi"><strong>{{ $l->user->name }}, {{ $l->item->name }}</strong><b class="merah">{{ $l->dueText() }}</b></div></a>@empty<p class="tiada">Semua pulang ikut masa.</p>@endforelse</section>
<section class="kad"><h2>Paling kerap dipinjam</h2>@php($max = max(1, $top->max('n')))@forelse ($top as $t)<a class="ukur" href="{{ route('items.show', $t->id) }}"><span>{{ $t->name }} <small>{{ $t->code }}</small></span><b>{{ $t->n }}</b><i style="width: {{ round($t->n / $max * 100) }}%"></i></a>@empty<p class="tiada">Belum ada pinjaman dalam 90 hari.</p>@endforelse</section>
<section class="kad"><h2>Tak dipakai 90 hari</h2>@forelse ($idle as $i)<a class="baris" href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="42" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->place() }}</span></div></a>@empty<p class="tiada">Semua alat ada dipakai.</p>@endforelse</section>
</div>
</x-layout>
