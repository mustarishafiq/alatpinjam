@php($done = session('done'))
@php($who = $done && $done['who'] ? App\Models\User::ours()->find($done['who']) : null)
<!doctype html>
<html lang="ms"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><meta name="referrer" content="no-referrer"><meta name="theme-color" content="#00804a"><title>Kaunter {{ $place->name }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}"><script src="{{ asset('vendor/jsQR.js') }}" defer></script><script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script></head>
<body class="kaunter" data-kiosk="{{ route('kiosk', $kiosk) }}" @if($item || $done) data-idle="{{ $done ? 8 : 90 }}" @endif>
<div class="kn-kiri">
    <div class="kn-atas">@if ($item)<a href="{{ route('kiosk', $kiosk) }}"><x-ico n="silang" />Batal</a>@else<strong>{{ $place->name }}</strong>@endif<span data-clock>{{ now()->format('g.i') }}</span></div>
    @if ($item)<div class="kn-gambar"><x-pic :i="$item" s="250" /></div><div><h1>{{ $item->name }}</h1><p>{{ $item->code }}, {{ $item->place() }}</p></div>
    @else<div class="kn-gambar kamera" data-scan="{{ route('kiosk', $kiosk) }}" data-auto><video playsinline muted hidden></video><div class="bingkai" hidden></div><button type="button" class="btn utama besar" data-cam><x-ico n="scan" />Buka kamera</button><p data-cammsg></p></div>
    <form class="tulis"><input name="q" required maxlength="120" aria-label="Kod alat" placeholder="Scan atau taip kod" autocomplete="off" autocapitalize="characters" data-focus><button class="btn putih">Cari</button></form>@endif
</div>
<main class="kn-kanan">
@if ($errors->any())<div class="mesej salah" role="alert"><x-ico n="rosak" /><p>{{ $errors->first() }}</p></div>@endif
@if ($done)
    <div class="kn-siap" role="status"><span class="kn-muka">@if ($who)<x-face :u="$who" s="150" />@endif<i><x-ico n="ok" s="26" w="3" /></i></span><h2>{{ $done['text'] }}</h2><p>{{ $done['sub'] }}</p><a class="btn utama besar" href="{{ route('kiosk', $kiosk) }}">Scan alat lain</a></div>
@elseif ($item && $item->state() === 'ada')
    <form method="post" action="{{ route('kiosk.take', $kiosk) }}" class="borang" data-kioskform>@csrf<input type="hidden" name="item" value="{{ $item->id }}">
        <h2>Siapa ambil?</h2>
        <div class="kn-orang">@foreach ($people as $p)<label><input type="radio" name="user" value="{{ $p->id }}" required data-name="{{ \Illuminate\Support\Str::before($p->name, ' ') }}" @if($p->pin) data-pin @endif @checked((int) old('user') === $p->id)><x-face :u="$p" s="84" /><span>{{ $p->name }}</span></label>@endforeach</div>
        <fieldset class="pilih"><legend>Bawa ke mana?</legend><div class="pil radio">@foreach ($places as $l)<label><input type="radio" name="location_id" value="{{ $l->id }}" @checked((int) old('location_id') === $l->id)>{{ $l->name }}</label>@endforeach<label><input type="radio" name="location_id" value="" @checked(! old('location_id'))>Belum pasti</label></div></fieldset>
        <fieldset class="pilih"><legend>Pulang bila?</legend><div class="pil radio">@foreach ([0 => 'Hari ini', 1 => 'Esok', 3 => '3 hari', 7 => 'Seminggu'] as $n => $t)<label><input type="radio" name="days" value="{{ $n }}" @checked((int) old('days', 3) === $n)>{{ $t }}</label>@endforeach</div></fieldset>
        <label class="medan" data-pinbox hidden>PIN<input type="password" name="pin" inputmode="numeric" maxlength="6" autocomplete="off"></label>
        <button class="btn utama besar" data-go>Ambil</button></form>
@elseif ($item && $item->openLoan)
    <div class="kn-siap"><x-face :u="$item->openLoan->user" s="130" /><h2>Ada pada {{ $item->openLoan->user->name }}</h2><p class="{{ $item->openLoan->isLate() ? 'merah' : '' }}">{{ $item->openLoan->dueText() }}</p>
    <form method="post" action="{{ route('kiosk.return', $kiosk) }}">@csrf<input type="hidden" name="item" value="{{ $item->id }}">@if ($item->meter !== null)<label class="medan">Bacaan meter jam <small>(terakhir {{ number_format($item->meter) }})</small><input type="number" name="meter" min="0" max="9999999" inputmode="numeric" value="{{ old('meter') }}"></label>@endif<button class="btn utama besar" name="condition" value="baik">Pulangkan, keadaan baik</button><button class="btn halus besar" name="condition" value="rosak">Pulangkan, ada rosak</button></form></div>
@elseif ($item)<div class="kn-siap"><h2>{{ ['servis' => 'Alat ni perlu diservis dulu', 'hilang' => 'Alat ni ditanda hilang. Beritahu admin yang kau dah jumpa.', 'simpan' => 'Alat ni dah tak dipakai'][$item->state()] ?? 'Alat ni sedang dibaiki' }}</h2><a class="btn utama besar" href="{{ route('kiosk', $kiosk) }}">Scan alat lain</a></div>
@else
    @if ($q !== '')<div class="mesej salah" role="alert"><x-ico n="rosak" /><p>Tak jumpa "{{ $q }}". Cuba lagi atau pilih di bawah.</p></div>@endif
    <h2>Scan, atau pilih alat</h2>
    <div class="kn-alat">@forelse ($list as $i)<a href="{{ route('kiosk', ['kiosk' => $kiosk, 'q' => $i->code]) }}"><x-pic :i="$i" s="74" /><strong>{{ $i->name }}</strong><small>{{ $i->code }}</small>@if ($i->openLoan)<span class="{{ $i->openLoan->isLate() ? 'merah' : 'amber' }}">{{ $i->openLoan->user->name }}</span>@elseif ($i->blocked())<span class="merah">Perlu servis</span>@else<span class="hijau">Ada</span>@endif</a>@empty<p class="tiada">Belum ada alat di sini.</p>@endforelse</div>
@endif
</main>
</body></html>
