@php($me = auth()->user())
<x-layout title="{{ $person->is($me) ? 'Alat pada kau' : $person->name }}" tab="people-show" :back="$person->is($me) ? route('home') : route('people')">
<div class="sempit">
<section class="kad"><div class="baris"><x-face :u="$person" s="72" /><div class="isi"><strong class="nama">{{ $person->name }}</strong><span>{{ $person->openLoans->isEmpty() ? 'Tak pegang alat' : "Pegang {$person->openLoans->count()} alat" }}</span></div></div>
    @if ($person->phone && ! $person->is($me))<div class="dua"><a class="btn lembut" href="tel:{{ preg_replace('/[^0-9+]/', '', $person->phone) }}"><x-ico n="tel" s="20" />Telefon</a><a class="btn lembut" target="_blank" rel="noopener" href="https://wa.me/{{ $person->waNumber() }}"><x-ico n="wa" s="20" />WhatsApp</a></div>@endif
</section>
@if ($person->openLoans->isNotEmpty())<section class="kad"><h2>Sedang pegang</h2>@foreach ($person->openLoans as $l)<div class="baris"><a href="{{ route('items.show', $l->item) }}" aria-label="{{ $l->item->name }}"><x-pic :i="$l->item" s="56" /></a><div class="isi"><strong>{{ $l->item->name }} <small>{{ $l->item->code }}</small></strong><span>{{ $l->location?->name ?? 'Lokasi belum direkod' }}</span><b class="{{ $l->isLate() ? 'merah' : 'hijau' }}">{{ $l->dueText() }}</b></div><a class="btn {{ $person->is($me) ? 'utama' : 'lembut' }}" href="{{ route('items.show', $l->item) }}{{ $person->is($me) ? '#pulang' : '' }}">{{ $person->is($me) ? 'Pulang' : 'Lihat' }}</a></div>@endforeach</section>@endif
@can('admin')
<section class="kad"><h2>Akaun</h2>
    @if ($link = session('invite'))<div class="jemput"><p>Hantar pautan ni kepada {{ $person->name }}. Ia boleh diguna sekali dalam masa 7 hari.</p><input readonly value="{{ $link }}" aria-label="Pautan jemputan"><div class="dua"><button type="button" class="btn utama" data-copy="{{ $link }}">Salin</button>@if ($person->phone)<a class="btn lembut" target="_blank" rel="noopener" href="https://wa.me/{{ $person->waNumber() }}?text={{ rawurlencode("Hai {$person->name}, ini pautan untuk masuk ".config('app.name').": $link") }}"><x-ico n="wa" s="20" />WhatsApp</a>@endif</div></div>
    @elseif ($person->active)<div class="baris"><div class="isi"><strong>{{ $person->password ? 'Ada akses app' : 'Kaunter sahaja' }}</strong><span>{{ $person->email ?? 'Belum ada e-mel' }}</span></div><form method="post" action="{{ route('people.invite', $person) }}">@csrf<button class="btn lembut">{{ $person->password ? 'Set semula' : 'Jemput' }}</button></form></div>@endif
    <form method="post" action="{{ route('people.update', $person) }}" enctype="multipart/form-data" class="borang">@csrf @method('put')
        <label class="medan">Nama<input name="name" required maxlength="80" value="{{ old('name', $person->name) }}"></label>
        <div class="dua"><label class="medan">Telefon<input name="phone" type="tel" maxlength="20" value="{{ old('phone', $person->phone) }}"></label><label class="medan">Peranan<select name="role"><option value="staff" @selected($person->role === 'staff')>Ahli</option><option value="admin" @selected($person->role === 'admin')>Admin</option></select></label></div>
        <label class="medan">PIN kaunter <small>{{ $person->pin ? '(dah ada, isi untuk tukar)' : '(tak wajib)' }}</small><input name="pin" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" autocomplete="off"></label>
        @if ($person->pin)<label class="suis"><input type="checkbox" name="drop_pin" value="1"><span>Buang PIN</span></label>@endif
        <x-photo-input label="Tukar gambar" />
        <input type="hidden" name="alerts" value="1">
        @if ($person->wa_stopped_at && ! $person->is($me))<p class="petua">{{ $person->name }} dah berhenti terima WhatsApp. Dia sendiri boleh hidupkan semula dalam Akaun, atau balas MULA.</p>
        @else<label class="suis"><input type="checkbox" name="wa_on" value="1" @checked($person->wa_on)><span>Peringatan WhatsApp<small>Tanda hanya kalau dia dah setuju.</small></span></label>@endif
        @if ($person->is($me))<label class="suis"><input type="checkbox" name="mail_on" value="1" @checked($person->mail_on)><span>Peringatan e-mel</span></label>@endif
        <label class="suis"><input type="checkbox" name="active" value="1" @checked($person->active)><span>Akaun aktif<small>Tutup bila orang ni dah berhenti.</small></span></label>
        <button class="btn utama besar">Simpan</button></form>
</section>
@endcan
<section class="kad"><h2>Sejarah</h2>@forelse ($history as $a)<div class="baris"><x-pic :i="$a->item" s="42" /><div class="isi"><strong>{{ ucfirst($a->says()) }}</strong><span>{{ bila($a->created_at) }}</span></div></div>@empty<p class="tiada">Belum ada sejarah.</p>@endforelse</section>
</div>
</x-layout>
