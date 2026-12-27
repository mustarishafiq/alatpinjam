@php($ready = $plan['ready'])
<x-layout title="{{ __('Check the list') }}" tab="items-form" :back="route('import')">
<div class="sempit">
<section class="kad"><p class="petua nama-fail">{{ $d['file'] }}</p>
    <div class="angka semak-angka"><div><strong class="hijau">{{ $plan['units'] }}</strong>{{ __('will be added') }}</div><div><strong>{{ count($plan['skipped']) }}</strong>{{ __('already there') }}</div><div><strong class="{{ $plan['bad'] ? 'merah' : '' }}">{{ count($plan['bad']) }}</strong>bermasalah</div></div>
    @if ($d['ignored'])<p class="petua">{{ __('Unused columns: :implode', ['implode' => implode(', ', array_slice($d['ignored'], 0, 8))]) }}</p>@endif
</section>
@if ($plan['bad'])<section class="kad"><h2>{{ __('Rows with problems') }}</h2><p class="petua">{{ __('These rows will not be added. Fix them in Excel and choose the file again, or continue without them.') }}</p>
    <div class="senarai">@foreach (array_slice($plan['bad'], 0, 50) as $b)<div class="baris"><span class="no-baris">{{ __('Row :b', ['b' => $b['row']]) }}</span><div class="isi"><strong>{{ $b['name'] ?: __('No name') }}</strong><span class="merah">{{ $b['why'] }}</span></div></div>@endforeach</div>
    @if (count($plan['bad']) > 50)<p class="tiada">{{ trans_choice('And :n more row.|And :n more rows.', count($plan['bad']) - 50, ['n' => count($plan['bad']) - 50]) }}</p>@endif
</section>@endif
@if ($plan['places'])<section class="kad"><h2>{{ trans_choice(':n new place will be created|:n new places will be created', count($plan['places']), ['n' => count($plan['places'])]) }}</h2><p class="petua">{{ __('If the spelling is wrong, fix it in Excel first.') }}</p><div class="tempat-baru">@foreach (array_slice($plan['places'], 0, 40) as $p)<span>{{ $p }}</span>@endforeach @if (count($plan['places']) > 40)<span>{{ __('and :n more', ['n' => count($plan['places']) - 40]) }}</span>@endif</div></section>@endif
@if ($ready)<section class="kad"><h2>{{ __('Will be added') }}</h2>
    <div class="senarai">@foreach (array_slice($ready, 0, 50) as $i)<div class="baris"><x-pic :i="new App\Models\Item(['icon' => $i['icon']])" s="52" /><div class="isi"><strong>{{ $i['name'] }} <small>{{ $i['code'] }}</small></strong><span>{{ implode(', ', array_filter([$i['place'], $i['shelf']])) ?: __('No storage place yet') }}</span>@if ($i['twin'])<b class="amber">{{ __('This name already exists. Make sure these are extra units.') }}</b>@endif</div>@if ($i['count'] > 1)<span class="chip c-ada">{{ trans_choice(':i unit|:i units', $i['count'], ['i' => $i['count']]) }}</span>@endif</div>@endforeach</div>
    @if (count($ready) > 50)<p class="tiada">{{ trans_choice('And :n more row.|And :n more rows.', count($ready) - 50, ['n' => count($ready) - 50]) }}</p>@endif
</section>@endif
@if ($plan['skipped'])<section class="kad"><h2>{{ __('Already there, skipped') }}</h2>
    <div class="senarai">@foreach (array_slice($plan['skipped'], 0, 20) as $b)<div class="baris"><span class="no-baris">{{ __('Row :b', ['b' => $b['row']]) }}</span><div class="isi"><strong>{{ $b['name'] }}</strong><span>{{ $b['why'] }}</span></div></div>@endforeach</div>
    @if (count($plan['skipped']) > 20)<p class="tiada">{{ trans_choice('And :n more row.|And :n more rows.', count($plan['skipped']) - 20, ['n' => count($plan['skipped']) - 20]) }}</p>@endif
</section>@endif
<div class="kad lekat"><div class="dua">
    @if ($ready)<form method="post" action="{{ route('import.check') }}">@csrf<button class="btn utama besar">{{ trans_choice('Add :plan tool|Add :plan tools', $plan['units'], ['plan' => $plan['units']]) }}</button></form>@endif
    <a class="btn {{ $ready ? 'halus' : 'utama' }} besar" href="{{ route('import') }}">{{ __('Choose another file') }}</a>
</div></div>
</div>
</x-layout>
