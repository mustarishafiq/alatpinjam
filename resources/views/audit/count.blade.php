@php($exp = $rows->where('expected', true))
@php($todo = $exp->whereNull('found_at'))
@php($found = $exp->whereNotNull('found_at')->sortByDesc('found_at'))
@php($extra = $rows->where('expected', false))
<x-layout title="{{ __('Audit :place', ['place' => $audit->place]) }}" tab="audit-kira" :back="route('audit')">
<div class="audit" data-audit>
<div class="audit-scan"><section class="kad scan-kad">
    <div class="kira"><strong><b data-n="found">{{ $found->count() }}</b> / {{ $exp->count() }}</strong><span>{{ __('tools found') }}</span><progress data-bar max="{{ max(1, $exp->count()) }}" value="{{ $found->count() }}" aria-label="{{ __('Audit progress') }}"></progress></div>
    <div class="kamera kamera-mula" data-scan data-auto><video playsinline muted hidden></video><div class="bingkai" hidden></div><p class="contoh-teks">{{ __('Scan one by one, the camera stays open') }}</p><button type="button" class="btn utama besar" data-cam><x-ico n="scan" />{{ __('Open camera') }}</button><p data-cammsg></p></div>
    <p class="hasil" data-hasil role="status" hidden></p>
    <button type="button" class="btn lembut besar" data-nfcread hidden>{{ __('Tap an NFC tag') }}</button>
    <form method="post" action="{{ route('audit.mark', $audit) }}" class="tulis" data-kira data-taip>@csrf<input name="q" required maxlength="120" aria-label="{{ __('Tool code') }}" placeholder="{{ __('Code, for example HMR-001') }}" autocapitalize="characters" autocomplete="off"><button class="btn utama">{{ __('Count') }}</button></form>
</section></div>
<div class="audit-senarai">
    <section class="kad" @if($extra->isEmpty()) hidden @endif data-kad="extra"><h2>{{ __('Wrong place') }}</h2><p class="petua">{{ __('It is here, but the record says somewhere else.') }}</p><div class="senarai" data-list="extra">@foreach ($extra as $r)@include('audit.row')@endforeach</div></section>
    <section class="kad"><h2>{{ __('Not found yet') }}</h2><div class="senarai" data-list="todo">@foreach ($todo as $r)@include('audit.row')@endforeach</div><p class="tiada" data-habis @if($todo->isNotEmpty()) hidden @endif>{{ $exp->isEmpty() ? __('No tools are recorded here. Scan whatever you find.') : __('Everything has been found.') }}</p></section>
    <section class="kad" @if($found->isEmpty()) hidden @endif data-kad="found"><h2>{{ __('Found') }}</h2><div class="senarai" data-list="found">@foreach ($found as $r)@include('audit.row')@endforeach</div></section>
</div>
<section class="kad lekat sebaris"><div class="dua"><a class="btn utama besar" href="{{ route('audit.review', $audit) }}">{{ __('Review and finish') }}</a><form method="post" action="{{ route('audit.destroy', $audit) }}" data-confirm="{{ __('Cancel this audit? The whole count will be deleted.') }}">@csrf @method('delete')<button class="btn halus besar">{{ __('Cancel') }}</button></form></div></section>
</div>
<script src="{{ asset('vendor/jsQR.js') }}" defer></script>
</x-layout>
