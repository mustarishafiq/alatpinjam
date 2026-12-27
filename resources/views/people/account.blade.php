<x-layout title="Akaun" tab="account" :back="route('home')">
<div class="sempit">
<form method="post" enctype="multipart/form-data" class="kad borang">@csrf @method('put')
    <div class="baris"><x-face :u="$me" s="72" /><div class="isi"><strong class="nama">{{ $me->name }}</strong><span>{{ $me->email }}</span></div></div>
    @can('admin')<label class="medan">Nama syarikat<input name="team" maxlength="80" value="{{ old('team', $me->team->name) }}"></label>@endcan
    <div class="dua"><label class="medan">Nama<input name="name" required maxlength="80" value="{{ old('name', $me->name) }}"></label><label class="medan">Telefon<input name="phone" type="tel" maxlength="20" value="{{ old('phone', $me->phone) }}"></label></div>
    <fieldset class="pilih peringatan"><legend>Peringatan di luar app</legend><input type="hidden" name="alerts" value="1">
        <label class="suis"><input type="checkbox" name="wa_on" value="1" @checked(old('alerts') ? old('wa_on') : $me->wa_on)><span>WhatsApp<small>Aku setuju terima peringatan alat pada nombor telefon di atas.</small></span></label>
        <label class="suis"><input type="checkbox" name="mail_on" value="1" @checked(old('alerts') ? old('mail_on') : $me->mail_on)><span>E-mel<small>{{ $me->email }}</small></span></label></fieldset>
    <x-photo-input label="Tukar gambar" />
    <label class="medan">PIN kaunter <small>{{ $me->pin ? '(dah ada, isi untuk tukar)' : '(4 hingga 6 angka)' }}</small><input name="pin" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" autocomplete="off"></label>
    <div class="dua"><label class="medan">Kata laluan sekarang<input type="password" name="current" autocomplete="current-password"></label><label class="medan">Kata laluan baru<input type="password" name="password" minlength="8" autocomplete="new-password"></label></div>
    <button class="btn utama besar">Simpan</button>
</form>
@can('admin')<section class="kad senarai"><a class="baris" href="{{ route('places') }}"><i class="bulat hijau"><x-ico n="peta" s="20" /></i><div class="isi"><strong>Tempat dan kaunter</strong><span>Stor, site, bengkel dan tablet</span></div></a><a class="baris" href="{{ route('audit') }}"><i class="bulat hijau"><x-ico n="senarai" s="20" /></i><div class="isi"><strong>Audit stok</strong><span>Kira alat dan cari yang hilang</span></div></a><a class="baris" href="{{ route('service') }}"><i class="bulat hijau"><x-ico n="servis" s="20" /></i><div class="isi"><strong>Servis alat</strong><span>Jadual, rekod dan kos</span></div></a><a class="baris" href="{{ route('alerts') }}"><i class="bulat hijau"><x-ico n="loceng" s="20" /></i><div class="isi"><strong>Peringatan</strong><span>WhatsApp dan e-mel yang dihantar</span></div></a><a class="baris" href="{{ route('labels') }}"><i class="bulat hijau"><x-ico n="tag" s="20" /></i><div class="isi"><strong>Cetak label</strong><span>QR dan kod untuk semua alat</span></div></a></section>@endcan
<form method="post" action="{{ route('logout') }}">@csrf<button class="btn halus besar"><x-ico n="keluar" />Keluar</button></form>
</div>
</x-layout>
