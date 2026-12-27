<x-layout title="Servis alat" tab="service" :back="route('home')">
<x-slot:actions><a class="btn lembut" href="{{ route('service.csv') }}">Muat turun CSV</a></x-slot:actions>
@if ($plans->isEmpty())
<div class="sempit"><section class="kad belum"><i><x-ico n="servis" s="34" /></i><h2>Belum ada jadual servis</h2><p>Buka alat yang perlu diservis, contohnya genset, dan tekan Tambah jadual.</p><a class="btn utama" href="{{ route('items') }}">Pilih alat</a></section></div>
@else
<section class="kad angka tiga"><div><strong class="{{ $plans->has('due') ? 'merah' : '' }}">{{ $plans->get('due')?->count() ?? 0 }}</strong>perlu servis</div><div><strong>{{ $plans->get('soon')?->count() ?? 0 }}</strong>dah dekat</div><div><strong>{{ number_format($cost, 0) }}</strong>RM tahun ini</div></section>
<div class="lajur">
@foreach ($groups as $k => $title)@if ($plans->has($k))<section class="kad"><h2>{{ $title }}</h2>@foreach ($plans[$k] as $p)<x-plan :p="$p" />@endforeach</section>@endif @endforeach
</div>
@endif
@if ($logs->isNotEmpty())
<section class="kad"><h2>Rekod servis</h2><div class="senarai">@foreach ($logs as $l)<a class="baris" href="{{ route('items.show', $l->item_id) }}#kad-servis"><x-pic :i="$l->item" s="46" /><div class="isi"><strong>{{ $l->item->name }} <small>{{ $l->item->code }}</small></strong><span>{{ $l->work }}</span><span>{{ tarikh($l->done_on) }}{{ $l->vendor ? ", {$l->vendor}" : '' }}</span></div>@if ($l->cost !== null)<span class="kos">RM{{ number_format($l->cost, 2) }}</span>@endif</a>@endforeach</div>{{ $logs->links('pager') }}</section>
@endif
</x-layout>
