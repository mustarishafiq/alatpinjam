<x-layout title="{{ $item->exists ? 'Ubah alat' : 'Tambah alat' }}" tab="items-form" :back="$item->exists ? route('items.show', $item) : route('items')">
<div class="sempit">
@unless ($item->exists)<a class="kad baris pintas" href="{{ route('import') }}"><i class="bulat hijau"><x-ico n="jadual" /></i><div class="isi"><strong>Banyak alat?</strong><span>Masukkan semua sekali dari Excel</span></div><x-ico n="depan" /></a>@endunless
<form method="post" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" enctype="multipart/form-data" class="kad borang">@csrf @if ($item->exists) @method('put') @endif
    <label class="medan">Nama alat<input name="name" required maxlength="80" value="{{ old('name', $item->name) }}" placeholder="Contoh: Hammer"></label>
    <fieldset class="pilih"><legend>Gambar</legend><div class="ikon-pilih">
        <label><input type="radio" name="icon" value="" @checked(! old('icon', $item->icon))><span><x-ico n="kotak" s="30" w="1.6" /></span>Lain</label>
        @foreach (App\Models\Item::ICONS as $k => $n)<label><input type="radio" name="icon" value="{{ $k }}" @checked(old('icon', $item->icon) === $k)><span><img src="{{ asset("img/alat/$k.webp") }}" alt=""></span>{{ $n }}</label>@endforeach
    </div></fieldset>
    <x-photo-input label="{{ $item->photo ? 'Tukar gambar sendiri' : 'Guna gambar sendiri' }}" />
    <div class="dua"><label class="medan">Tempat simpan<select name="home_id"><option value="">Belum tetap</option>@foreach ($places as $p)<option value="{{ $p->id }}" @selected((string) old('home_id', $item->home_id) === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></label>
    <label class="medan">Rak <small>(tak wajib)</small><input name="shelf" maxlength="40" value="{{ old('shelf', $item->shelf) }}" placeholder="Contoh: Rak B2"></label></div>
    <div class="dua"><label class="medan">Kod ukiran<input name="code" maxlength="30" value="{{ old('code', $item->code) }}" placeholder="Dibuat sendiri" autocapitalize="characters"></label>
    @unless ($item->exists)<label class="medan">Berapa unit?<input type="number" name="count" min="1" max="50" value="{{ old('count', 1) }}" inputmode="numeric"></label>@else<label class="medan">No. siri<input name="serial" maxlength="80" value="{{ old('serial', $item->serial) }}"></label>@endunless</div>
    @unless ($item->exists)<label class="medan">No. siri <small>(tak wajib)</small><input name="serial" maxlength="80" value="{{ old('serial') }}"></label>@endunless
    <label class="medan">Harga beli <small>(RM, tak wajib)</small><input type="number" name="price" min="0" step="0.01" inputmode="decimal" value="{{ old('price', $item->price) }}"></label>
    <label class="medan">Nota <small>(tak wajib)</small><textarea name="notes" rows="2" maxlength="1000">{{ old('notes', $item->notes) }}</textarea></label>
    @if ($item->exists)<label class="suis"><input type="checkbox" name="retire" value="1" @checked(old('retire', $item->status === 'retired'))><span>Simpan alat ni<small>Tak dipakai lagi. Sejarah kekal.</small></span></label>@endif
    <button class="btn utama besar">{{ $item->exists ? 'Simpan' : 'Tambah alat' }}</button>
</form>
</div>
</x-layout>
