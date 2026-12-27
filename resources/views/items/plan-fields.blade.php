@php($edit = $p->exists)
<label class="medan">Servis apa?<input name="name" required maxlength="80" value="{{ $edit ? $p->name : old('name') }}" list="jenis-servis" placeholder="Contoh: Tukar minyak enjin"></label>
<fieldset class="pilih"><legend>Berapa kerap?</legend>
    <div class="kerap medan"><input type="number" name="every" min="1" max="999" inputmode="numeric" aria-label="Setiap berapa" value="{{ $edit ? $p->every : old('every', 6) }}"><select name="unit" aria-label="Unit masa">@foreach (App\Models\ServicePlan::UNITS as $k => $n)<option value="{{ $k }}" @selected(($edit ? $p->unit : old('unit', 'month')) === $k)>{{ $n }}</option>@endforeach</select></div>
    <div class="kerap medan"><input type="number" name="every_hours" min="1" max="99999" inputmode="numeric" aria-label="Setiap berapa jam guna" value="{{ $edit ? $p->every_hours : old('every_hours') }}"><span>jam guna, kalau ada meter</span></div>
    <p class="petua">Kalau isi dua-dua, ikut yang sampai dulu.</p></fieldset>
<div class="dua"><label class="medan">Terakhir servis<input type="date" name="last_on" required max="{{ today()->toDateString() }}" value="{{ $edit ? $p->last_on->toDateString() : old('last_on', today()->toDateString()) }}"></label>
<label class="medan">Meter masa tu <small>(jam)</small><input type="number" name="last_hours" min="0" max="9999999" inputmode="numeric" value="{{ $edit ? $p->last_hours : old('last_hours', $item->meter) }}"></label></div>
<label class="suis"><input type="checkbox" name="block" value="1" @checked($edit ? $p->block : old('block'))><span>Tahan pinjaman kalau lewat servis<small>Alat tak boleh diambil sampai servis dibuat.</small></span></label>
