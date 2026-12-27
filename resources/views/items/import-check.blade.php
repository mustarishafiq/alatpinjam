@php($ready = $plan['ready'])
<x-layout title="Semak senarai" tab="items-form" :back="route('import')">
<div class="sempit">
<section class="kad"><p class="petua nama-fail">{{ $d['file'] }}</p>
    <div class="angka semak-angka"><div><strong class="hijau">{{ $plan['units'] }}</strong>akan masuk</div><div><strong>{{ count($plan['skipped']) }}</strong>dah ada</div><div><strong class="{{ $plan['bad'] ? 'merah' : '' }}">{{ count($plan['bad']) }}</strong>bermasalah</div></div>
    @if ($d['ignored'])<p class="petua">Lajur yang tak dipakai: {{ implode(', ', array_slice($d['ignored'], 0, 8)) }}</p>@endif
</section>
@if ($plan['bad'])<section class="kad"><h2>Baris bermasalah</h2><p class="petua">Baris ni tak akan dimasukkan. Betulkan dalam Excel dan pilih fail semula, atau teruskan tanpa baris ni.</p>
    <div class="senarai">@foreach (array_slice($plan['bad'], 0, 50) as $b)<div class="baris"><span class="no-baris">Baris {{ $b['row'] }}</span><div class="isi"><strong>{{ $b['name'] ?: 'Tiada nama' }}</strong><span class="merah">{{ $b['why'] }}</span></div></div>@endforeach</div>
    @if (count($plan['bad']) > 50)<p class="tiada">Dan {{ count($plan['bad']) - 50 }} baris lagi.</p>@endif
</section>@endif
@if ($plan['places'])<section class="kad"><h2>{{ count($plan['places']) }} tempat baru akan dibuat</h2><p class="petua">Kalau ejaannya silap, betulkan dalam Excel dulu.</p><div class="tempat-baru">@foreach (array_slice($plan['places'], 0, 40) as $p)<span>{{ $p }}</span>@endforeach @if (count($plan['places']) > 40)<span>dan {{ count($plan['places']) - 40 }} lagi</span>@endif</div></section>@endif
@if ($ready)<section class="kad"><h2>Akan dimasukkan</h2>
    <div class="senarai">@foreach (array_slice($ready, 0, 50) as $i)<div class="baris"><x-pic :i="new App\Models\Item(['icon' => $i['icon']])" s="52" /><div class="isi"><strong>{{ $i['name'] }} <small>{{ $i['code'] }}</small></strong><span>{{ implode(', ', array_filter([$i['place'], $i['shelf']])) ?: 'Tempat belum tetap' }}</span>@if ($i['twin'])<b class="amber">Nama ni dah ada. Pastikan ni unit tambahan.</b>@endif</div>@if ($i['count'] > 1)<span class="chip c-ada">{{ $i['count'] }} unit</span>@endif</div>@endforeach</div>
    @if (count($ready) > 50)<p class="tiada">Dan {{ count($ready) - 50 }} baris lagi.</p>@endif
</section>@endif
@if ($plan['skipped'])<section class="kad"><h2>Dah ada, dilangkau</h2>
    <div class="senarai">@foreach (array_slice($plan['skipped'], 0, 20) as $b)<div class="baris"><span class="no-baris">Baris {{ $b['row'] }}</span><div class="isi"><strong>{{ $b['name'] }}</strong><span>{{ $b['why'] }}</span></div></div>@endforeach</div>
    @if (count($plan['skipped']) > 20)<p class="tiada">Dan {{ count($plan['skipped']) - 20 }} baris lagi.</p>@endif
</section>@endif
<div class="kad lekat"><div class="dua">
    @if ($ready)<form method="post" action="{{ route('import.check') }}">@csrf<button class="btn utama besar">Masukkan {{ $plan['units'] }} alat</button></form>@endif
    <a class="btn {{ $ready ? 'halus' : 'utama' }} besar" href="{{ route('import') }}">Pilih fail lain</a>
</div></div>
</div>
</x-layout>
