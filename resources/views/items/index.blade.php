<x-layout title="{{ $place ? $place->name : __('Tools') }}" tab="items" :back="$place ? route('items') : null">
@can('admin')<x-slot:actions><a class="btn utama" href="{{ route('items.create') }}"><x-ico n="tambah" s="20" />{{ __('Add') }}</a></x-slot:actions>
@endcan
@if (! $place && ($kits || auth()->user()->isAdmin()))<a class="kad baris pintas" href="{{ route('kits') }}"><i class="bulat hijau"><x-ico n="set" /></i><div class="isi"><strong>{{ __('Tool kits') }}</strong><span>{{ $kits ? trans_choice(':kits kit, take all its tools at once|:kits kits, take all the tools at once', $kits, ['kits' => $kits]) : __('Group tools that always travel together') }}</span></div><x-ico n="depan" /></a>@endif
<section class="kad rapat">
    <form class="cari garis hp"><x-ico n="cari" s="20" /><input name="search" value="{{ request('search') }}" aria-label="{{ __('Search tools or people') }}" placeholder="{{ __('Search tools or people') }}">@if ($state)<input type="hidden" name="status" value="{{ $state }}">@endif @if ($place)<input type="hidden" name="place" value="{{ $place->id }}">@endif</form>
    <nav class="tapis geser" aria-label="{{ __('Filter by status') }}">@foreach (App\Http\Controllers\ItemController::STATES as $k => $n)<a href="{{ route('items', array_filter(['status' => $k, 'search' => request('search'), 'place' => $place?->id])) }}" @if($state === $k) aria-current="true" @endif>{{ __($n) }}</a>@endforeach</nav>
    <div class="senarai dua-lajur">
    @forelse ($items as $i)
        <a class="baris" href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="60" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->openLoan ? $i->openLoan->user->name.', ' : '' }}{{ $i->place() }}</span>@if ($i->openLoan)<b class="{{ $i->openLoan->isLate() ? 'merah' : 'amber' }}">{{ $i->openLoan->dueText() }}</b>@endif</div><x-chip :s="$i->state()" /></a>
    @empty<p class="tiada">{{ request('search') ? __('Nothing found. Try other words.') : __('No tools here.') }}</p>@endforelse
    </div>
    {{ $items->links('pager') }}
</section>
@can('admin')<p class="kaki"><a href="{{ route('import') }}">{{ __('Import from Excel') }}</a><a href="{{ route('labels') }}">{{ __('Print all labels') }}</a><a href="{{ route('items', ['status' => 'retired']) }}">{{ __('Retired tools') }}</a></p>@endcan
</x-layout>
