@php($on = array_map('intval', (array) old('items', $picked)))
<x-layout title="{{ $kit->exists ? __('Edit kit') : __('New kit') }}" tab="kits-form" :back="$kit->exists ? route('kits.show', $kit) : route('kits')">
<div class="sempit">
<form method="post" action="{{ $kit->exists ? route('kits.update', $kit) : route('kits.store') }}" class="kad borang" data-bilang="2">@csrf @if ($kit->exists) @method('put') @endif
    <label class="medan">{{ __('Kit name') }}<input name="name" required maxlength="80" value="{{ old('name', $kit->name) }}" placeholder="{{ __('Example: Wiring kit') }}"></label>
    <label class="medan">{{ __('Notes') }} <small>{{ __('(optional)') }}</small><input name="notes" maxlength="500" value="{{ old('notes', $kit->notes) }}" placeholder="{{ __('Example: in the blue box') }}"></label>
    <fieldset class="tanda-senarai"><legend>{{ __('Choose a tool') }}</legend>
    <div class="cari garis"><x-ico n="cari" s="20" /><input type="search" data-saring aria-label="{{ __('Filter tools') }}" placeholder="{{ __('Filter by name or code') }}"></div>
    <div class="gulung">@foreach ($items->sortBy(fn ($i) => ! in_array($i->id, $picked)) as $i)<label class="baris pilih-baris" data-cari="{{ Str::lower("{$i->name} {$i->code}") }}"><input type="checkbox" name="items[]" value="{{ $i->id }}" data-ada @checked(in_array($i->id, $on))><x-pic :i="$i" s="44" lazy /><span class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->location?->name ?? __('No location recorded') }}</span></span></label>@endforeach
    <p class="tiada" data-kosong @if($items->isNotEmpty()) hidden @endif>{{ $items->isEmpty() ? __('Add tools first, then you can make a kit.') : __('Nothing found. Try other words.') }}</p></div></fieldset>
    <button class="btn utama besar" data-n-alat="{{ __('Save kit, # tool|Save kit, # tools') }}">{{ __('Save kit') }}</button>
</form>
@if ($kit->exists)<form method="post" action="{{ route('kits.destroy', $kit) }}" data-confirm="{{ __('Delete :kit? The tools in it are not deleted.', ['kit' => $kit->name]) }}">@csrf @method('delete')<button class="btn halus besar merah">{{ __('Delete kit') }}</button></form>@endif
</div>
</x-layout>
