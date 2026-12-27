@php($me = auth()->user())
@php($ok = $kit->ready())
@php($old = old('items'))
<x-layout title="{{ $kit->name }}" tab="kits-show" :back="route('kits')">
@can('admin')<x-slot:actions><a class="bulat" href="{{ route('kits.edit', $kit) }}" aria-label="Ubah {{ $kit->name }}"><x-ico n="ubah" /></a></x-slot:actions>
@endcan
<div class="set">
<section class="kad set-atas">
    <div><h2>{{ $kit->readyText() }}</h2>@if ($kit->notes)<p>{{ $kit->notes }}</p>@endif</div>
    @foreach ($held as $loans)@php($u = $loans->first()->user)@php($first = $loans->sortBy('due_on')->first())
    <div class="baris"><x-face :u="$u" s="50" /><div class="isi"><strong>{{ $u->is($me) ? 'Kau' : $u->name }} pegang {{ $loans->count() }} alat</strong><b class="{{ $first->isLate() ? 'merah' : 'hijau' }}">{{ $first->dueText() }}</b></div>@if ($u->is($me) || $me->isAdmin())<button type="button" class="btn {{ $u->is($me) ? 'utama' : 'lembut' }}" data-open="pulang-{{ $u->id }}" aria-label="Pulangkan alat {{ $u->name }}">Pulang</button>@endif</div>
    @endforeach
    @if ($ok)<button type="button" class="btn {{ $held->has($me->id) ? 'lembut' : 'utama' }} besar" data-open="ambil"><x-ico n="ambil" />{{ $ok === $kit->items->count() ? 'Ambil semua' : "Ambil $ok alat yang ada" }}</button>@endif
</section>
<section class="kad"><h2>Dalam set ni</h2><div class="senarai">
@foreach ($kit->items as $i)<a class="baris" href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="52" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->openLoan ? $i->openLoan->user->name.', ' : '' }}{{ $i->place() }}</span></div><x-chip :s="$i->state()" /></a>@endforeach
</div></section>
@if ($qr)<section class="kad tag-kad"><h2>QR set</h2><div class="tag-isi"><div class="qr">{!! $qr !!}</div><div><p>Lekat pada kotak. Scan sekali untuk ambil atau pulangkan semua alat.</p><div class="dua"><a class="btn lembut" href="{{ route('kits.label', $kit) }}">Cetak label</a><button type="button" class="btn lembut" data-nfc="{{ $kit->url() }}" hidden>Tulis ke NFC</button></div><p class="petua" data-nfcmsg></p></div></div></section>@endif
</div>
@if ($ok)
<x-panel id="ambil" title="Ambil {{ $kit->name }}"><form method="post" action="{{ route('kits.take', $kit) }}" enctype="multipart/form-data" data-bilang>@csrf
    <fieldset class="tanda-senarai"><legend>Alat yang dibawa</legend>
    @foreach ($kit->items->sortBy(fn ($i) => $i->state() !== 'ada') as $i)
    @if ($i->state() === 'ada')@php($b = $i->bookings->first(fn ($b) => $b->user_id !== $me->id))
    <label class="baris pilih-baris"><input type="checkbox" name="items[]" value="{{ $i->id }}" data-ada @checked($old === null ? ! $b || $b->starts_on->gt(today()->addDays(3)) : in_array($i->id, $old))><x-pic :i="$i" s="44" /><span class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong>@if ($b)<b class="amber">{{ $b->user->name }} tempah {{ tarikh($b->starts_on) }}</b>@else<span>{{ $i->place() }}</span>@endif</span></label>
    @else<div class="baris tak-ada"><x-pic :i="$i" s="44" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->openLoan ? "Ada pada {$i->openLoan->user->name}" : 'Tak boleh diambil' }}</span></div><x-chip :s="$i->state()" /></div>@endif
    @endforeach</fieldset>
    <x-who :people="$people" /><x-place-select :places="$places" /><x-due />
    <label class="medan">Untuk apa? <small>(tak wajib)</small><input name="purpose" maxlength="120" value="{{ old('purpose') }}" placeholder="Contoh: pasang pintu"></label>
    <x-photo-input label="Ambil gambar keadaan" /><x-gps />
    <button class="btn utama besar" data-n-alat="Ambil # alat">Ambil</button></form></x-panel>
@endif
@foreach ($held as $loans)@php($u = $loans->first()->user)@continue(! $u->is($me) && ! $me->isAdmin())
<x-panel id="pulang-{{ $u->id }}" title="Pulangkan {{ $kit->name }}"><form method="post" action="{{ route('kits.return', $kit) }}" enctype="multipart/form-data" data-bilang>@csrf<input type="hidden" name="holder" value="{{ $u->id }}">
    <fieldset class="tanda-senarai tanda-pulang"><legend>Apa yang dah balik?</legend><p class="petua">Buang tanda pada alat yang tertinggal. Ia kekal pada {{ $u->is($me) ? 'kau' : $u->name }}.</p>
    @foreach ($loans as $l)@php($i = $l->item)
    <div class="baris pilih-baris"><input type="checkbox" name="items[]" value="{{ $i->id }}" id="p{{ $i->id }}" data-ada @checked($old === null || in_array($i->id, $old))><x-pic :i="$i" s="44" /><label class="isi" for="p{{ $i->id }}"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong></label><label class="suis"><input type="checkbox" name="broken[]" value="{{ $i->id }}" @checked(in_array($i->id, old('broken', [])))><span>Rosak</span></label>
    @if ($i->meter !== null)<label class="medan meter">Meter jam <small>(terakhir {{ number_format($i->meter) }})</small><input type="number" name="meter[{{ $i->id }}]" min="0" max="9999999" inputmode="numeric" value="{{ old("meter.{$i->id}") }}"></label>@endif</div>
    @endforeach</fieldset>
    <x-place-select :places="$places" label="Letak di mana?" empty="Tempat simpan asal" />
    <label class="medan">Nota <small>(tak wajib)</small><input name="note" maxlength="500" value="{{ old('note') }}"></label><x-photo-input label="Ambil gambar" />
    <button class="btn utama besar" data-n-alat="Pulangkan # alat">Pulangkan</button></form></x-panel>
@endforeach
</x-layout>
