@php($exp = $rows->where('expected', true))
@php($todo = $exp->whereNull('found_at'))
@php($found = $exp->whereNotNull('found_at')->sortByDesc('found_at'))
@php($extra = $rows->where('expected', false))
<x-layout title="Audit {{ $audit->place }}" tab="audit-kira" :back="route('audit')">
<div class="audit" data-audit>
<div class="audit-scan"><section class="kad scan-kad">
    <div class="kira"><strong><b data-n="found">{{ $found->count() }}</b> / {{ $exp->count() }}</strong><span>alat dijumpai</span><progress data-bar max="{{ max(1, $exp->count()) }}" value="{{ $found->count() }}" aria-label="Kemajuan audit"></progress></div>
    <div class="kamera kamera-mula" data-scan data-auto><video playsinline muted hidden></video><div class="bingkai" hidden></div><p class="contoh-teks">Scan satu-satu, kamera kekal terbuka</p><button type="button" class="btn utama besar" data-cam><x-ico n="scan" />Buka kamera</button><p data-cammsg></p></div>
    <p class="hasil" data-hasil role="status" hidden></p>
    <button type="button" class="btn lembut besar" data-nfcread hidden>Tap tag NFC</button>
    <form method="post" action="{{ route('audit.mark', $audit) }}" class="tulis" data-kira data-taip>@csrf<input name="q" required maxlength="120" aria-label="Kod alat" placeholder="Kod, contoh HMR-001" autocapitalize="characters" autocomplete="off"><button class="btn utama">Kira</button></form>
</section></div>
<div class="audit-senarai">
    <section class="kad" @if($extra->isEmpty()) hidden @endif data-kad="extra"><h2>Salah tempat</h2><p class="petua">Ada di sini, tapi rekodnya di tempat lain.</p><div class="senarai" data-list="extra">@foreach ($extra as $r)@include('audit.row')@endforeach</div></section>
    <section class="kad"><h2>Belum jumpa</h2><div class="senarai" data-list="todo">@foreach ($todo as $r)@include('audit.row')@endforeach</div><p class="tiada" data-habis @if($todo->isNotEmpty()) hidden @endif>{{ $exp->isEmpty() ? 'Tak ada alat direkod di sini. Scan apa yang kau jumpa.' : 'Semua dah dijumpai.' }}</p></section>
    <section class="kad" @if($found->isEmpty()) hidden @endif data-kad="found"><h2>Dah jumpa</h2><div class="senarai" data-list="found">@foreach ($found as $r)@include('audit.row')@endforeach</div></section>
</div>
<section class="kad lekat sebaris"><div class="dua"><a class="btn utama besar" href="{{ route('audit.review', $audit) }}">Semak dan tamat</a><form method="post" action="{{ route('audit.destroy', $audit) }}" data-confirm="Batalkan audit ni? Semua kiraan akan dipadam.">@csrf @method('delete')<button class="btn halus besar">Batal</button></form></div></section>
</div>
<script src="{{ asset('vendor/jsQR.js') }}" defer></script>
</x-layout>
