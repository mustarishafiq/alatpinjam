@php($prev = $month->copy()->subMonth())
@php($next = $month->copy()->addMonth())
@php($rm = fn ($n) => 'RM'.number_format($n, fmod($n, 1) ? 2 : 0))
<x-layout title="{{ __('Monthly report') }}" tab="reports" :back="route('reports')">
<x-slot:actions><button type="button" class="btn utama" onclick="print()"><x-ico n="cetak" s="20" />{{ __('Print') }}</button></x-slot:actions>
<div class="bulanan">
<div class="bulan"><a class="btn putih" href="{{ route('reports.month', ['month' => $prev->format('Y-m')]) }}" aria-label="{{ $prev->translatedFormat('F Y') }}">{{ $prev->translatedFormat('M') }}</a>
    <div><strong>{{ $month->translatedFormat('F Y') }}</strong><span>{{ auth()->user()->team->name }}{{ $month->isSameMonth(today()) ? __(', up to :date', ['date' => tarikh(today())]) : '' }}</span></div>
    <a @class(['btn putih', 'mati' => $next->isFuture()]) href="{{ route('reports.month', ['month' => $next->format('Y-m')]) }}" aria-label="{{ $next->translatedFormat('F Y') }}">{{ $next->translatedFormat('M') }}</a></div>
<section class="kad ringkas">
    <div><span>{{ __('Loans') }}</span><strong>{{ $now['loans'] }}</strong><small>{{ $prev->translatedFormat('F') }}: {{ $last['loans'] }}</small></div>
    <div><span>{{ __('Returned on time') }}</span><strong>{{ $now['ontime'] === null ? __('None') : $now['ontime'].'%' }}</strong><small>{{ $now['due'] ? __(':x of :now', ['x' => ($now['due'] - $now['late']), 'now' => $now['due']]) : __('Nothing was due yet') }}</small></div>
    <div><span>{{ __('Service cost') }}</span><strong>{{ $rm($now['cost']) }}</strong><small>{{ $prev->translatedFormat('F') }}: {{ $rm($last['cost']) }}</small></div>
    <div><span>{{ __('Damage reports') }}</span><strong>{{ $now['broken'] }}</strong><small>{{ $prev->translatedFormat('F') }}: {{ $last['broken'] }}</small></div>
</section>
<div class="lajur dua-kad">
<section class="kad"><h2>{{ __('Who returned late') }}</h2>
@forelse ($people as $p)<a class="baris" href="{{ route('people.show', $p->user) }}"><x-face :u="$p->user" /><div class="isi"><strong>{{ $p->user->name }}</strong><span>{{ __('Late :late of :due', ['late' => $p->late, 'due' => $p->due]) }}</span><b class="{{ $p->open ? 'merah' : 'amber' }}">{{ $p->open ? trans_choice('Still out, :worst day late|Still out, :worst days late', $p->worst, ['worst' => $p->worst]) : trans_choice('Longest: :worst day late|Longest: :worst days late', $p->worst, ['worst' => $p->worst]) }}</b></div></a>
@empty<p class="tiada">{{ $now['due'] ? __('Everyone returned on time.') : __('No tools were due.') }}</p>@endforelse</section>
<section class="kad"><h2>{{ __('Tools worth replacing') }}</h2>
@forelse ($replace as $r)<a class="baris" href="{{ route('items.show', $r->item) }}"><x-pic :i="$r->item" s="52" /><div class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong>@if ($r->share !== null)<span>{{ __('Service :rm, purchase price :rm2', ['rm' => $rm($r->cost), 'rm2' => $rm($r->item->price)]) }}</span>@elseif ($r->cost > 0)<span>{{ __('Service :rm, no purchase price yet', ['rm' => $rm($r->cost)]) }}</span>@endif
<b class="{{ $r->share >= 1 ? 'merah' : 'amber' }}">{{ implode(', ', array_filter([$r->share !== null && $r->share >= App\Support\Monthly::REPLACE_AT ? __(':round% of the price', ['round' => round($r->share * 100)]) : null, $r->broken ? trans_choice('broken :broken time|broken :broken times', $r->broken, ['broken' => $r->broken]) : null])) }}</b></div></a>
@empty<p class="tiada">{{ __('Nothing for now.') }}</p>@endforelse
<p class="petua">{{ __('Over 12 months: service has cost half the purchase price, or it broke :broken_at times.', ['broken_at' => App\Support\Monthly::BROKEN_AT]) }} @if ($noprice) {{ trans_choice(':noprice tool has no purchase price yet.|:noprice tools have no purchase price yet.', $noprice, ['noprice' => $noprice]) }}@endif</p></section>
<section class="kad"><h2>{{ __('Service cost by tool') }}</h2>@php($max = max(1, $costs->max('cost')))
@forelse ($costs->take(10) as $r)<a class="ukur" href="{{ route('items.show', $r->item) }}"><span>{{ $r->item->name }} <small>{{ $r->item->code }}</small></span><b>{{ $rm($r->cost) }}</b><i style="width: {{ round($r->cost / $max * 100) }}%"></i></a>
@empty<p class="tiada">{{ __('No service costs this month.') }}</p>@endforelse
@if ($costs->count() > 10)<p class="petua">{{ trans_choice('And :x more tool, :rm.|And :x more tools, :rm.', $costs->count() - 10, ['x' => $costs->count() - 10, 'rm' => $rm($costs->slice(10)->sum('cost'))]) }}</p>@endif</section>
<section class="kad"><h2>{{ __('Borrowed most') }}</h2>@php($max = max(1, $used->max('n')))
@forelse ($used as $r)<a class="ukur" href="{{ route('items.show', $r->item) }}"><span>{{ $r->item->name }} <small>{{ $r->item->code }}</small></span><b>{{ trans_choice(':n time|:n times', $r->n, ['n' => $r->n]) }}</b>@if ($used->min('n') < $max)<i style="width: {{ round($r->n / $max * 100) }}%"></i>@endif</a>
@empty<p class="tiada">{{ __('No loans this month.') }}</p>@endforelse</section>
</div>
</div>
</x-layout>
