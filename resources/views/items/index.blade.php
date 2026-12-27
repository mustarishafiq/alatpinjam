<x-layout title="{{ $place ? $place->name : __('Tools') }}" tab="items" :back="$place ? route('items') : null">
@php($link = fn (array $d) => route('items', array_filter($d + ['status' => $state, 'search' => request('search'), 'place' => $place?->id])))
<x-slot:actions><nav class="rupa" aria-label="{{ __('View') }}">@foreach (['cards' => ['semua', __('Pictures')], 'list' => ['senarai', __('List')]] as $v => [$n, $t])<a href="{{ $link(['view' => $v]) }}" aria-label="{{ $t }}" @if($cards === ($v === 'cards')) aria-current="true" @endif><x-ico :n="$n" s="20" /></a>@endforeach</nav>
@can('admin')<a class="btn utama" href="{{ route('items.create') }}"><x-ico n="tambah" s="20" />{{ __('Add') }}</a>@endcan</x-slot:actions>
<x-slot:under><form class="cari hp" id="search"><x-ico n="cari" s="20" /><input name="search" value="{{ request('search') }}" aria-label="{{ __('Search tools or people') }}" placeholder="{{ __('Search tools or people') }}">@if ($state)<input type="hidden" name="status" value="{{ $state }}">@endif @if ($place)<input type="hidden" name="place" value="{{ $place->id }}">@endif</form></x-slot:under>
<nav class="tapis geser" aria-label="{{ __('Filter by status') }}">@foreach (App\Http\Controllers\ItemController::STATES as $k => $n)<a href="{{ $link(['status' => $k]) }}" @if($state === $k) aria-current="true" @endif>{{ __($n) }}@if ($counts[$k] ?? 0) <b>{{ $counts[$k] }}</b>@endif</a>@endforeach</nav>
@if (! $place && ! $state && ! request('search') && ($kits->isNotEmpty() || auth()->user()->isAdmin()))<a class="kad baris pintas" href="{{ route('kits') }}">@if ($k = $kits->first(fn ($k) => $k->items->isNotEmpty()))<x-kit-pic :kit="$k" s="62" />@else<i class="bulat hijau"><x-ico n="set" /></i>@endif<div class="isi"><strong>{{ __('Tool kits') }}</strong><span>{{ $kits->isNotEmpty() ? trans_choice(':kits kit, take all its tools at once|:kits kits, take all the tools at once', $kits->count(), ['kits' => $kits->count()]) : __('Group tools that always travel together') }}</span></div><x-ico n="depan" /></a>@endif
@if ($items->isEmpty())<section class="kad"><p class="tiada">{{ request('search') ? __('Nothing found. Try other words.') : __('No tools here.') }}</p></section>
@elseif ($cards)<div class="alat-grid">@foreach ($items as $i)<x-tool-card :i="$i" />@endforeach</div>
@else<section class="kad rapat"><div class="senarai dua-lajur">
    @foreach ($items as $i)
        <a class="baris" href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="60" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->openLoan ? $i->openLoan->user->name.', ' : '' }}{{ $i->place() }}</span>@if ($i->openLoan)<b class="{{ $i->openLoan->isLate() ? 'merah' : 'amber' }}">{{ $i->openLoan->dueText() }}</b>@endif</div><x-chip :s="$i->state()" /></a>
    @endforeach
</div></section>@endif
{{ $items->links('pager') }}
@can('admin')<p class="kaki"><a href="{{ route('import') }}">{{ __('Import from Excel') }}</a><a href="{{ route('labels') }}">{{ __('Print all labels') }}</a><a href="{{ route('items', ['status' => 'retired']) }}">{{ __('Retired tools') }}</a></p>@endcan
</x-layout>
