<x-layout title="Tempat" tab="places" :back="route('account')">
<x-slot:actions><a class="btn lembut lebar-saja" href="{{ route('audit') }}">Audit stok</a><button type="button" class="btn utama" data-open="t-baru"><x-ico n="tambah" s="20" />Tambah</button></x-slot:actions>
<div class="tempat-senarai">
@forelse ($places as $p)
<section class="kad tempat-kad"><div class="tempat-foto">@if ($p->photo)<img src="{{ gambar($p->photo) }}" alt="">@else<x-ico n="peta" s="40" />@endif<button type="button" class="bulat" data-open="t-{{ $p->id }}" aria-label="Ubah {{ $p->name }}"><x-ico n="ubah" /></button></div>
<div class="tempat-nama"><h2>{{ $p->name }}</h2><p>{{ App\Models\Location::KINDS[$p->kind] }}, {{ $p->items_count }} alat</p>@if ($p->lat === null)<b class="amber">Belum ada di peta</b>@endif</div>
@if ($p->kiosk_token)<div class="jemput"><p>Buka pautan ni pada tablet di {{ $p->name }}. Sesiapa yang ada pautan boleh rekod pinjaman, jadi jangan kongsi.</p><input readonly value="{{ route('kiosk', $p->kiosk_token) }}" aria-label="Pautan kaunter"><div class="dua"><button type="button" class="btn utama" data-copy="{{ route('kiosk', $p->kiosk_token) }}">Salin</button><form method="post" action="{{ route('places.kiosk', $p) }}" data-confirm="Tablet yang guna pautan ni akan berhenti berfungsi. Tutup kaunter?">@csrf<button class="btn halus">Tutup kaunter</button></form></div></div>
@else<form method="post" action="{{ route('places.kiosk', $p) }}">@csrf<input type="hidden" name="on" value="1"><button class="btn lembut besar"><x-ico n="tablet" s="20" />Hidupkan kaunter tablet</button></form>@endif
</section>
@empty<section class="kad"><p class="tiada">Tambah stor atau site pertama kau.</p></section>@endforelse
</div>
@foreach ($places->concat([null]) as $p)
<x-panel id="t-{{ $p?->id ?? 'baru' }}" title="{{ $p ? 'Ubah tempat' : 'Tambah tempat' }}"><form method="post" action="{{ $p ? route('places.update', $p) : route('places.store') }}" enctype="multipart/form-data">@csrf @if ($p) @method('put') @endif
    <div class="dua"><label class="medan">Nama<input name="name" required maxlength="60" value="{{ $p?->name ?? old('name') }}" placeholder="Contoh: Site A"></label><label class="medan">Jenis<select name="kind">@foreach (App\Models\Location::KINDS as $k => $n)<option value="{{ $k }}" @selected(($p?->kind ?? old('kind')) === $k)>{{ $n }}</option>@endforeach</select></label></div>
    <label class="medan">Alamat <small>(tak wajib)</small><input name="address" maxlength="190" value="{{ $p?->address ?? old('address') }}"></label>
    <div class="pilih-titik"><span>Titik di peta</span><div class="peta-kecil" data-pick data-tiles="{{ config('app.map_tiles') }}" data-credit="{{ config('app.map_credit') }}"></div><button type="button" class="btn halus" data-here><x-ico n="gps" s="20" /><span>Aku di sini sekarang</span></button><input type="hidden" name="lat" value="{{ $p?->lat }}"><input type="hidden" name="lng" value="{{ $p?->lng }}"></div>
    <x-photo-input label="{{ $p?->photo ? 'Tukar gambar' : 'Tambah gambar' }}" /><button class="btn utama besar">Simpan</button></form>
    @if ($p)<form method="post" action="{{ route('places.destroy', $p) }}" data-confirm="Padam {{ $p->name }}?">@csrf @method('delete')<button class="btn halus besar merah">Padam tempat</button></form>@endif
</x-panel>
@endforeach
<x-slot:head><link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}"><script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script></x-slot:head>
</x-layout>
