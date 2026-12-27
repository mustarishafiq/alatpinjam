@php($me = auth()->user())
@php($mine = $loan && $loan->user_id === $me->id)
@php($s = $item->state())
<x-layout title="{{ $item->name }}" tab="items-show" :back="route('items')">
@can('admin')<x-slot:actions><a class="bulat" href="{{ route('items.edit', $item) }}" aria-label="Ubah {{ $item->name }}"><x-ico n="ubah" /></a></x-slot:actions>
@endcan
<div class="butir">
<section class="kad butir-atas">
    <div class="butir-gambar"><x-pic :i="$item" s="220" /></div>
    <div class="butir-isi">
        <div class="butir-kod"><span>{{ $item->code }}</span><x-chip :s="$s" /></div>
        <h2>{{ match ($s) { 'ada' => 'Boleh diambil', 'dibaiki' => 'Sedang dibaiki', 'simpan' => 'Dah disimpan', 'servis' => 'Perlu servis dulu', 'hilang' => 'Tak dijumpai', default => 'Ada pada '.($mine ? 'kau' : $loan->user->name) } }}</h2>
        @if ($loan)
        <div class="baris"><x-face :u="$loan->user" s="50" /><div class="isi"><strong>{{ $loan->user->name }}</strong><b class="{{ $loan->isLate() ? 'merah' : 'hijau' }}">{{ $loan->dueText() }}</b></div></div>
        @endif
        <dl>
            <div><dt>{{ $loan ? 'Lokasi terakhir' : 'Lokasi' }}</dt><dd>{{ $item->place() }}@if ($item->lat) <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $item->lat }},{{ $item->lng }}">GPS</a>@endif</dd></div>
            @if ($loan)<div><dt>Diambil</dt><dd>{{ bila($loan->taken_at) }}</dd></div>@if ($loan->purpose)<div><dt>Untuk</dt><dd>{{ $loan->purpose }}</dd></div>@endif
            @elseif ($item->seen_at)<div><dt>Direkod</dt><dd>{{ bila($item->seen_at) }}</dd></div>@endif
            @if ($item->home && $item->home_id !== $item->location_id)<div><dt>Tempat simpan</dt><dd>{{ $item->home->name }}{{ $item->shelf ? ", {$item->shelf}" : '' }}</dd></div>@endif
            @if ($item->kits->isNotEmpty())<div><dt>Dalam set</dt><dd>@foreach ($item->kits as $k)<a href="{{ route('kits.show', $k) }}">{{ $k->name }}</a>{{ $loop->last ? '' : ', ' }}@endforeach</dd></div>@endif
            @if ($item->serial)<div><dt>No. siri</dt><dd>{{ $item->serial }}</dd></div>@endif
            @if ($item->price !== null && $me->isAdmin())<div><dt>Harga beli</dt><dd>RM{{ number_format($item->price, 2) }}</dd></div>@endif
            @if ($item->notes)<div><dt>Nota</dt><dd>{{ $item->notes }}</dd></div>@endif
        </dl>
        <div class="aksi">
        @if ($s === 'ada')<button type="button" class="btn utama besar" data-open="ambil"><x-ico n="ambil" />Ambil</button>
        @elseif ($mine)<button type="button" class="btn utama besar" data-open="pulang"><x-ico n="pulang" />Pulangkan</button>
        @elseif ($loan)<button type="button" class="btn utama besar" data-open="alih"><x-ico n="tukar" />Ambil alih</button>
            <div class="dua">@if ($loan->user->phone)<a class="btn lembut" href="tel:{{ preg_replace('/[^0-9+]/', '', $loan->user->phone) }}"><x-ico n="tel" s="20" />Telefon</a><a class="btn lembut" target="_blank" rel="noopener" href="https://wa.me/{{ $loan->user->waNumber() }}?text={{ rawurlencode("Hai {$loan->user->name}, {$item->name} ({$item->code}) boleh pulangkan? ".$loan->dueText().'.') }}"><x-ico n="wa" s="20" />WhatsApp</a>@endif
            <form method="post" action="{{ route('remind', $item) }}">@csrf<button class="btn lembut"><x-ico n="loceng" s="20" />Ingatkan</button></form>
            <form method="post" action="{{ route('wait', $item) }}">@csrf<button class="btn lembut">{{ $waiting ? 'Batal giliran' : 'Aku nak lepas ni' }}</button></form></div>
            @can('admin')<button type="button" class="btn halus" data-open="pulang">Rekod dipulangkan</button>@endcan
        @elseif ($s === 'dibaiki')@can('admin')<form method="post" action="{{ route('fixed', $item) }}">@csrf<button class="btn utama besar"><x-ico n="ok" />Dah siap dibaiki</button></form>@endcan
        @endif
        @if ($s === 'hilang')<p class="petua">Ditanda hilang {{ lcfirst(bila($item->lost_at)) }}. Kalau dah jumpa, rekod di mana alat tu sekarang.</p><button type="button" class="btn utama besar" data-open="lokasi"><x-ico n="ok" />Dah jumpa</button>@endif
        @if ($s === 'servis')<p class="petua">Alat ni tak boleh dipinjam sampai servis dibuat.</p>@can('admin')<button type="button" class="btn utama besar" data-open="servis"><x-ico n="servis" />Rekod servis</button>@endcan @endif
        @if (! in_array($s, ['simpan', 'hilang']))<div class="dua"><button type="button" class="btn halus" data-open="lokasi"><x-ico n="peta" s="20" />Kemas kini lokasi</button>@if ($s === 'ada' || $s === 'servis')<button type="button" class="btn halus" data-open="rosak"><x-ico n="rosak" s="20" />Lapor rosak</button>@endif</div>@endif
        </div>
    </div>
</section>
@if ($item->bookings->isNotEmpty())
<section class="kad"><h2>Tempahan</h2>@foreach ($item->bookings as $b)<div class="baris"><x-face :u="$b->user" /><div class="isi"><strong>{{ $b->user->name }}</strong><span>{{ tarikh($b->starts_on) }}{{ $b->starts_on->eq($b->ends_on) ? '' : ' hingga '.tarikh($b->ends_on) }}</span></div>@if ($b->user_id === $me->id || $me->isAdmin())<form method="post" action="{{ route('unbook', $b) }}">@csrf @method('delete')<button class="btn halus">Batal</button></form>@endif</div>@endforeach</section>
@endif
@include('items.service')
<section class="kad"><h2>Sejarah</h2>
    @forelse ($history as $a)<div class="baris"><x-face :u="$a->user" /><div class="isi"><strong>{{ $a->user->name }} {{ $a->says(true) }}</strong><span>{{ bila($a->created_at) }}</span>@if ($a->note)<p>{{ $a->note }}</p>@endif</div>@if ($a->photo)<a href="{{ gambar($a->photo) }}" target="_blank" rel="noopener"><img class="kecil-img" src="{{ gambar($a->photo) }}" alt="Gambar bukti" loading="lazy"></a>@endif</div>@empty<p class="tiada">Belum pernah dipinjam.</p>@endforelse
</section>
@can('admin')
<section class="kad tag-kad" id="tag"><h2>Tag</h2>
    <div class="tag-isi">@if ($qr)<div class="qr">{!! $qr !!}</div>@endif<div><p>Ukir atau cat <strong>{{ $item->code }}</strong> pada alat. Kod ni kekal walaupun tag hilang.</p>
    @if ($item->tags->where('ours', false)->count())<p>{{ $item->tags->where('ours', false)->count() }} tag atau barkod lain dah dipasangkan.</p>@endif
    <div class="dua"><a class="btn lembut" href="{{ route('labels', ['id' => $item->id]) }}">Cetak label</a>@if ($t = $item->tags->firstWhere('ours', true))<button type="button" class="btn lembut" data-nfc="{{ $t->url() }}" hidden>Tulis ke NFC</button><button type="button" class="btn lembut" data-copy="{{ $t->url() }}">Salin pautan NFC</button>@endif
    <form method="post" action="{{ route('tags.new', $item) }}" data-confirm="Tag lama akan terus mati. Ganti sekarang?">@csrf<button class="btn halus">Ganti tag</button></form></div><p class="petua" data-nfcmsg></p></div></div>
</section>
@endcan
</div>
@if ($s === 'ada')
<x-panel id="ambil" title="Ambil {{ $item->name }}"><form method="post" action="{{ route('take', $item) }}" enctype="multipart/form-data">@csrf
    <x-who :people="$people" /><x-place-select :places="$places" /><x-due />
    <label class="medan">Untuk apa? <small>(tak wajib)</small><input name="purpose" maxlength="120" value="{{ old('purpose') }}" placeholder="Contoh: pasang pintu"></label>
    <x-photo-input label="Ambil gambar keadaan" /><x-gps />
    <button class="btn utama besar">Ambil</button></form></x-panel>
@endif
@if ($s === 'ada' || $s === 'servis')
<x-panel id="rosak" title="Lapor rosak"><form method="post" action="{{ route('broken', $item) }}" enctype="multipart/form-data">@csrf
    <label class="medan">Apa yang rosak?<textarea name="note" required maxlength="500" rows="3">{{ old('note') }}</textarea></label><x-photo-input label="Tambah gambar" /><button class="btn bahaya besar">Hantar laporan</button></form></x-panel>
@endif
@if ($loan && ! $mine)
<x-panel id="alih" title="Ambil alih {{ $item->name }}"><form method="post" action="{{ route('handover', $item) }}" enctype="multipart/form-data">@csrf
    <p>Guna ni bila {{ $loan->user->name }} dah serahkan alat terus kepada kau.</p>
    <x-who :people="$people->where('id', '!=', $loan->user_id)" /><x-place-select :places="$places" :value="$loan->location_id" /><x-due /><x-photo-input label="Ambil gambar keadaan" /><x-gps />
    <button class="btn utama besar">Ambil alih</button></form></x-panel>
@endif
@if ($loan && ($mine || $me->isAdmin()))
<x-panel id="pulang" title="Pulangkan {{ $item->name }}"><form method="post" action="{{ route('return', $item) }}" enctype="multipart/form-data">@csrf
    <x-place-select :places="$places" :value="$item->home_id" label="Letak di mana?" empty="Tempat simpan asal" />
    <fieldset class="pilih"><legend>Keadaan alat</legend><div class="pil radio"><label><input type="radio" name="condition" value="baik" checked>Baik</label><label><input type="radio" name="condition" value="rosak">Ada rosak</label></div></fieldset>
    @if ($item->meter !== null)<label class="medan">Bacaan meter jam <small>(terakhir {{ number_format($item->meter) }})</small><input type="number" name="meter" min="0" max="9999999" inputmode="numeric" value="{{ old('meter') }}"></label>@endif
    <label class="medan">Nota <small>(tak wajib)</small><input name="note" maxlength="500" value="{{ old('note') }}"></label><x-photo-input label="Ambil gambar" />
    <button class="btn utama besar">Pulangkan</button></form></x-panel>
@endif
<x-panel id="lokasi" title="Kemas kini lokasi"><form method="post" action="{{ route('move', $item) }}" enctype="multipart/form-data">@csrf
    <x-place-select :places="$places" :value="$item->location_id" label="Alat ada di mana?" empty="Tempat lain" /><x-gps /><label class="medan">Nota <small>(tak wajib)</small><input name="note" maxlength="500"></label><x-photo-input label="Tambah gambar" />
    <button class="btn utama besar">Simpan lokasi</button></form></x-panel>
</x-layout>
