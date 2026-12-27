@php($g = fn ($k) => $groups->get($k) ?? collect())
@php($miss = $g('missing'))
@php($value = $miss->sum(fn ($r) => (float) $r->item->price))
@php($blank = $miss->filter(fn ($r) => $r->item->price === null)->count())
<x-layout title="{{ __('Audit result') }}" tab="audit" :back="route('audit')">
<x-slot:actions><button type="button" class="btn utama" onclick="print()"><x-ico n="cetak" s="20" />{{ __('Print') }}</button></x-slot:actions>
<div class="bulanan">
<div class="audit-tajuk"><x-face :u="$audit->user" s="50" /><div><strong>{{ $audit->place }}</strong><span>{{ __(':time, by :user', ['time' => bila($audit->closed_at), 'user' => $audit->user->name]) }}</span></div></div>
<section class="kad ringkas">
    <div><span>{{ __('Found') }}</span><strong>{{ $rows->where('expected', true)->where('result', 'found')->count() }}</strong><small>{{ trans_choice('of :n tool|of :n tools', $rows->where('expected', true)->count(), ['n' => $rows->where('expected', true)->count()]) }}</small></div>
    <div><span>{{ __('Not found') }}</span><strong class="{{ $miss->count() ? 'merah' : '' }}">{{ $miss->count() }}</strong><small>{{ $miss->count() ? 'alat' : __('Everything is here') }}</small></div>
    <div><span>{{ __('Value not found') }}</span><strong>RM{{ number_format($value, fmod($value, 1) ? 2 : 0) }}</strong><small>{{ $blank ? __(':blank without a price', ['blank' => $blank]) : __('at purchase price') }}</small></div>
    <div><span>{{ __('Wrong place') }}</span><strong>{{ $g('extra')->count() }}</strong><small>{{ trans_choice('tool|tools', $g('extra')->count()) }}</small></div>
</section>
<div class="lajur dua-kad">
@foreach (['missing' => __('Not found'), 'extra' => __('Wrong place'), 'out' => __('Still on loan'), 'moved' => __('Moved during the audit'), 'found' => __('Found')] as $k => $t)
@if ($g($k)->isNotEmpty())<section class="kad"><h2>{{ $t }}</h2>@foreach ($g($k) as $r)<a class="baris" href="{{ route('items.show', $r->item) }}"><x-pic :i="$r->item" s="44" /><div class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong>@if ($r->was)<span>{{ $r->was }}</span>@endif @if ($k === 'missing')<b class="{{ $r->item->lost_at ? 'merah' : 'hijau' }}">{{ $r->item->lost_at ? __('Still lost') : __('Not marked lost') }}</b>@endif</div></a>@endforeach</section>@endif
@endforeach
</div></div>
</x-layout>
