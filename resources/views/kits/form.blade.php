@php($on = array_map('intval', (array) old('items', $picked)))
<x-layout title="{{ $kit->exists ? 'Ubah set' : 'Set baru' }}" tab="kits-form" :back="$kit->exists ? route('kits.show', $kit) : route('kits')">
<div class="sempit">
<form method="post" action="{{ $kit->exists ? route('kits.update', $kit) : route('kits.store') }}" class="kad borang" data-bilang="2">@csrf @if ($kit->exists) @method('put') @endif
    <label class="medan">Nama set<input name="name" required maxlength="80" value="{{ old('name', $kit->name) }}" placeholder="Contoh: Set wiring"></label>
    <label class="medan">Nota <small>(tak wajib)</small><input name="notes" maxlength="500" value="{{ old('notes', $kit->notes) }}" placeholder="Contoh: dalam kotak biru"></label>
    <fieldset class="tanda-senarai"><legend>Pilih alat</legend>
    <div class="cari garis"><x-ico n="cari" s="20" /><input type="search" data-saring aria-label="Tapis alat" placeholder="Tapis nama atau kod"></div>
    <div class="gulung">@foreach ($items->sortBy(fn ($i) => ! in_array($i->id, $picked)) as $i)<label class="baris pilih-baris" data-cari="{{ Str::lower("{$i->name} {$i->code}") }}"><input type="checkbox" name="items[]" value="{{ $i->id }}" data-ada @checked(in_array($i->id, $on))><x-pic :i="$i" s="44" lazy /><span class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->location?->name ?? 'Lokasi belum direkod' }}</span></span></label>@endforeach
    <p class="tiada" data-kosong @if($items->isNotEmpty()) hidden @endif>{{ $items->isEmpty() ? 'Tambah alat dulu, kemudian baru boleh buat set.' : 'Tak jumpa. Cuba perkataan lain.' }}</p></div></fieldset>
    <button class="btn utama besar" data-n-alat="Simpan set, # alat">Simpan set</button>
</form>
@if ($kit->exists)<form method="post" action="{{ route('kits.destroy', $kit) }}" data-confirm="Padam {{ $kit->name }}? Alat di dalamnya tak dipadam.">@csrf @method('delete')<button class="btn halus besar merah">Padam set</button></form>@endif
</div>
</x-layout>
