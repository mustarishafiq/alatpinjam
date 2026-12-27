<x-layout title="{{ __('Places') }}" tab="places" :back="route('account')">
<x-slot:actions><a class="btn lembut lebar-saja" href="{{ route('audit') }}">{{ __('Stock audit') }}</a><button type="button" class="btn utama" data-open="t-baru"><x-ico n="tambah" s="20" />{{ __('Add') }}</button></x-slot:actions>
<div class="tempat-senarai">
@forelse ($places as $p)
<section class="kad tempat-kad"><div class="tempat-foto">@if ($p->photo)<img src="{{ gambar($p->photo) }}" alt="">@else<x-ico n="peta" s="40" />@endif<button type="button" class="bulat" data-open="t-{{ $p->id }}" aria-label="{{ __('Edit :p', ['p' => $p->name]) }}"><x-ico n="ubah" /></button></div>
<div class="tempat-nama"><h2>{{ $p->name }}</h2><p>{{ trans_choice(':kinds, :n tool|:kinds, :n tools', $p->items_count, ['kinds' => __(App\Models\Location::KINDS[$p->kind]), 'n' => $p->items_count]) }}</p>@if ($p->lat === null)<b class="amber">{{ __('Not on the map yet') }}</b>@endif</div>
@if ($p->kiosk_token)<div class="jemput"><p>{{ __('Open this link on the tablet at :p. Anyone with the link can record loans, so do not share it.', ['p' => $p->name]) }}</p><input readonly value="{{ route('kiosk', $p->kiosk_token) }}" aria-label="{{ __('Kiosk link') }}"><div class="dua"><button type="button" class="btn utama" data-copy="{{ route('kiosk', $p->kiosk_token) }}">{{ __('Copy') }}</button><form method="post" action="{{ route('places.kiosk', $p) }}" data-confirm="{{ __('Tablets using this link will stop working. Close the kiosk?') }}">@csrf<button class="btn halus">{{ __('Close kiosk') }}</button></form></div></div>
@else<form method="post" action="{{ route('places.kiosk', $p) }}">@csrf<input type="hidden" name="on" value="1"><button class="btn lembut besar"><x-ico n="tablet" s="20" />{{ __('Turn on tablet kiosk') }}</button></form>@endif
</section>
@empty<section class="kad"><p class="tiada">{{ __('Add your first store or site.') }}</p></section>@endforelse
</div>
@foreach ($places->concat([null]) as $p)
<x-panel id="t-{{ $p?->id ?? 'baru' }}" title="{{ $p ? __('Edit place') : __('Add place') }}"><form method="post" action="{{ $p ? route('places.update', $p) : route('places.store') }}" enctype="multipart/form-data">@csrf @if ($p) @method('put') @endif
    <div class="dua"><label class="medan">{{ __('Name') }}<input name="name" required maxlength="60" value="{{ $p?->name ?? old('name') }}" placeholder="{{ __('Example: Site A') }}"></label><label class="medan">{{ __('Type') }}<select name="kind">@foreach (App\Models\Location::KINDS as $k => $n)<option value="{{ $k }}" @selected(($p?->kind ?? old('kind')) === $k)>{{ __($n) }}</option>@endforeach</select></label></div>
    <label class="medan">{{ __('Address') }} <small>{{ __('(optional)') }}</small><input name="address" maxlength="190" value="{{ $p?->address ?? old('address') }}"></label>
    <div class="pilih-titik"><span>{{ __('Point on the map') }}</span><div class="peta-kecil" data-pick data-tiles="{{ config('app.map_tiles') }}" data-credit="{{ config('app.map_credit') }}"></div><button type="button" class="btn halus" data-here><x-ico n="gps" s="20" /><span>{{ __('I am here now') }}</span></button><input type="hidden" name="lat" value="{{ $p?->lat }}"><input type="hidden" name="lng" value="{{ $p?->lng }}"></div>
    <x-photo-input label="{{ $p?->photo ? __('Change photo') : __('Add photo') }}" /><button class="btn utama besar">{{ __('Save') }}</button></form>
    @if ($p)<form method="post" action="{{ route('places.destroy', $p) }}" data-confirm="{{ __('Delete :p?', ['p' => $p->name]) }}">@csrf @method('delete')<button class="btn halus besar merah">{{ __('Delete place') }}</button></form>@endif
</x-panel>
@endforeach
<x-slot:head><link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}"><script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script></x-slot:head>
</x-layout>
