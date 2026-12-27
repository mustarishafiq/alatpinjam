<x-layout title="{{ __('Scan a tool') }}" tab="scan">
<div class="sempit">
<section class="kad scan-kad">
    <div class="kamera kamera-mula" data-scan="{{ route('scan') }}"><video playsinline muted hidden></video><div class="bingkai" hidden></div><div class="contoh" aria-hidden="true"><img src="{{ asset('img/alat/drill.webp') }}" alt=""></div><p class="contoh-teks">{{ __('Point the camera at the QR or barcode') }}</p><button type="button" class="btn utama besar" data-cam><x-ico n="scan" />{{ __('Open camera') }}</button><p data-cammsg></p></div>
    <button type="button" class="btn lembut besar" data-nfcread hidden>{{ __('Tap an NFC tag') }}</button>
    <form action="{{ route('scan') }}" class="tulis"><input name="q" required maxlength="120" aria-label="{{ __('Engraved code or barcode') }}" placeholder="{{ __('Code, for example HMR-001') }}" value="{{ $q }}" autocapitalize="characters" autocomplete="off"><button class="btn utama">{{ __('Search') }}</button></form>
    <a class="btn halus besar" href="{{ route('items') }}">{{ __('Choose from the list') }}</a>
</section>
@if ($q !== '')
<section class="kad"><h2>{{ __('Could not find ":q"', ['q' => $q]) }}</h2>
    @if ($items->isNotEmpty())<p>{{ __('If this is a new tag or barcode, pair it with a tool.') }}</p>
    <form method="post" class="borang" action="{{ route('tags.pair') }}">@csrf<input type="hidden" name="value" value="{{ $q }}"><label class="medan">{{ __('Tools') }}<select name="item_id" required>@foreach ($items as $i)<option value="{{ $i->id }}">{{ $i->name }} ({{ $i->code }})</option>@endforeach</select></label><button class="btn utama besar">{{ __('Pair') }}</button></form>
    @else<p>{{ __('Check the code on the tool and try again, or ask the admin.') }}</p>@endif
</section>
@endif
@if ($q === '' && ($aku = auth()->user()->openLoans()->with(['item', 'location'])->orderBy('due_on')->limit(5)->get())->isNotEmpty())
<section class="kad"><h2>{{ __('Return without scanning') }}</h2>
@foreach ($aku as $l)<div class="baris"><a href="{{ route('items.show', $l->item) }}" aria-label="{{ $l->item->name }}"><x-pic :i="$l->item" s="56" /></a><div class="isi"><strong>{{ $l->item->name }} <small>{{ $l->item->code }}</small></strong><b class="{{ $l->isLate() ? 'merah' : 'hijau' }}">{{ $l->dueText() }}</b></div><a class="btn utama" href="{{ route('items.show', $l->item) }}#pulang">{{ __('Return') }}</a></div>@endforeach
</section>
@endif
</div>
<script src="{{ asset('vendor/jsQR.js') }}" defer></script>
</x-layout>
