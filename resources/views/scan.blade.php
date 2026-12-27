<x-layout title="Scan alat" tab="scan">
<div class="sempit">
<section class="kad scan-kad">
    <div class="kamera kamera-mula" data-scan="{{ route('scan') }}"><video playsinline muted hidden></video><div class="bingkai" hidden></div><div class="contoh" aria-hidden="true"><img src="{{ asset('img/alat/drill.webp') }}" alt=""></div><p class="contoh-teks">Halakan kamera pada QR atau barkod alat</p><button type="button" class="btn utama besar" data-cam><x-ico n="scan" />Buka kamera</button><p data-cammsg></p></div>
    <button type="button" class="btn lembut besar" data-nfcread hidden>Tap tag NFC</button>
    <form action="{{ route('scan') }}" class="tulis"><input name="q" required maxlength="120" aria-label="Kod ukiran atau barkod" placeholder="Kod, contoh HMR-001" value="{{ $q }}" autocapitalize="characters" autocomplete="off"><button class="btn utama">Cari</button></form>
    <a class="btn halus besar" href="{{ route('items') }}">Pilih dari senarai</a>
</section>
@if ($q !== '')
<section class="kad"><h2>Tak jumpa "{{ $q }}"</h2>
    @if ($items->isNotEmpty())<p>Kalau ni tag atau barkod baru, pasangkan pada alat.</p>
    <form method="post" class="borang" action="{{ route('tags.pair') }}">@csrf<input type="hidden" name="value" value="{{ $q }}"><label class="medan">Alat<select name="item_id" required>@foreach ($items as $i)<option value="{{ $i->id }}">{{ $i->name }} ({{ $i->code }})</option>@endforeach</select></label><button class="btn utama besar">Pasangkan</button></form>
    @else<p>Semak kod pada alat dan cuba lagi, atau tanya admin.</p>@endif
</section>
@endif
@if ($q === '' && ($aku = auth()->user()->openLoans()->with(['item', 'location'])->orderBy('due_on')->limit(5)->get())->isNotEmpty())
<section class="kad"><h2>Pulangkan tanpa scan</h2>
@foreach ($aku as $l)<div class="baris"><a href="{{ route('items.show', $l->item) }}" aria-label="{{ $l->item->name }}"><x-pic :i="$l->item" s="56" /></a><div class="isi"><strong>{{ $l->item->name }} <small>{{ $l->item->code }}</small></strong><b class="{{ $l->isLate() ? 'merah' : 'hijau' }}">{{ $l->dueText() }}</b></div><a class="btn utama" href="{{ route('items.show', $l->item) }}#pulang">Pulang</a></div>@endforeach
</section>
@endif
</div>
<script src="{{ asset('vendor/jsQR.js') }}" defer></script>
</x-layout>
