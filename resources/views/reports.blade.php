<x-layout title="{{ __('Reports') }}" tab="reports" :back="route('home')">
<x-slot:actions><a class="btn lembut" href="{{ route('reports.csv') }}">{{ __('Download CSV') }}</a></x-slot:actions>
<section class="kad angka"><div><strong>{{ $total }}</strong>{{ trans_choice('tool|tools', $total) }}</div><div><strong>{{ $out }}</strong>{{ __('on loan') }}</div><div><strong class="{{ $lateN ? 'merah' : '' }}">{{ $lateN }}</strong>{{ __('late') }}</div><div><strong>{{ $repair }}</strong>{{ __('in repair') }}</div></section>
<a class="kad baris pintas" href="{{ route('reports.month') }}"><i class="bulat hijau"><x-ico n="lapor" /></i><div class="isi"><strong>{{ __('Monthly report') }}</strong><span>{{ __('Late returns, service costs and tools worth replacing') }}</span></div><x-ico n="depan" /></a>
<div class="lajur">
<section class="kad"><h2>{{ __('Late returns') }}</h2>@forelse ($late as $l)<a class="baris" href="{{ route('items.show', $l->item) }}"><x-face :u="$l->user" /><div class="isi"><strong>{{ $l->user->name }}, {{ $l->item->name }}</strong><b class="merah">{{ $l->dueText() }}</b></div></a>@empty<p class="tiada">{{ __('Everyone returned on time.') }}</p>@endforelse</section>
<section class="kad"><h2>{{ __('Borrowed most') }}</h2>@php($max = max(1, $top->max('n')))@forelse ($top as $t)<a class="ukur" href="{{ route('items.show', $t->id) }}"><span>{{ $t->name }} <small>{{ $t->code }}</small></span><b>{{ $t->n }}</b><i style="width: {{ round($t->n / $max * 100) }}%"></i></a>@empty<p class="tiada">{{ __('No loans in the last 90 days.') }}</p>@endforelse</section>
<section class="kad"><h2>{{ __('Not used in 90 days') }}</h2>@forelse ($idle as $i)<a class="baris" href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="42" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->place() }}</span></div></a>@empty<p class="tiada">{{ __('Every tool has been used.') }}</p>@endforelse</section>
</div>
</x-layout>
