@php($done = session('done'))
@php($who = $done && $done['who'] ? App\Models\User::ours()->find($done['who']) : null)
<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><meta name="referrer" content="no-referrer"><meta name="theme-color" content="#00804a"><title>{{ __('Kiosk :place', ['place' => $place->name]) }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}"><script src="{{ asset('vendor/jsQR.js') }}" defer></script><script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script></head>
<body class="kaunter" data-kiosk="{{ route('kiosk', $kiosk) }}" @if($item || $done) data-idle="{{ $done ? 8 : 90 }}" @endif>
<div class="kn-kiri">
    <div class="kn-atas">@if ($item)<a href="{{ route('kiosk', $kiosk) }}"><x-ico n="silang" />{{ __('Cancel') }}</a>@else<strong>{{ $place->name }}</strong>@endif<span data-clock>{{ jam(now()) }}</span></div>
    @if ($item)<div class="kn-gambar"><x-pic :i="$item" s="250" /></div><div><h1>{{ $item->name }}</h1><p>{{ $item->code }}, {{ $item->place() }}</p></div>
    @else<div class="kn-gambar kamera" data-scan="{{ route('kiosk', $kiosk) }}" data-auto><video playsinline muted hidden></video><div class="bingkai" hidden></div><button type="button" class="btn utama besar" data-cam><x-ico n="scan" />{{ __('Open camera') }}</button><p data-cammsg></p></div>
    <form class="tulis"><input name="q" required maxlength="120" aria-label="{{ __('Tool code') }}" placeholder="{{ __('Scan or type a code') }}" autocomplete="off" autocapitalize="characters" data-focus><button class="btn putih">{{ __('Search') }}</button></form>@endif
</div>
<main class="kn-kanan">
@if ($errors->any())<div class="mesej salah" role="alert"><x-ico n="rosak" /><p>{{ $errors->first() }}</p></div>@endif
@if ($done)
    <div class="kn-siap" role="status"><span class="kn-muka">@if ($who)<x-face :u="$who" s="150" />@endif<i><x-ico n="ok" s="26" w="3" /></i></span><h2>{{ $done['text'] }}</h2><p>{{ $done['sub'] }}</p><a class="btn utama besar" href="{{ route('kiosk', $kiosk) }}">{{ __('Scan another tool') }}</a></div>
@elseif ($item && $item->state() === 'ada')
    <form method="post" action="{{ route('kiosk.take', $kiosk) }}" class="borang" data-kioskform>@csrf<input type="hidden" name="item" value="{{ $item->id }}">
        <h2>{{ __('Who is taking it?') }}</h2>
        <div class="kn-orang">@foreach ($people as $p)<label><input type="radio" name="user" value="{{ $p->id }}" required data-name="{{ \Illuminate\Support\Str::before($p->name, ' ') }}" @if($p->pin) data-pin @endif @checked((int) old('user') === $p->id)><x-face :u="$p" s="84" /><span>{{ $p->name }}</span></label>@endforeach</div>
        <fieldset class="pilih"><legend>{{ __('Where is it going?') }}</legend><div class="pil radio">@foreach ($places as $l)<label><input type="radio" name="location_id" value="{{ $l->id }}" @checked((int) old('location_id') === $l->id)>{{ $l->name }}</label>@endforeach<label><input type="radio" name="location_id" value="" @checked(! old('location_id'))>{{ __('Not sure yet') }}</label></div></fieldset>
        <fieldset class="pilih"><legend>{{ __('When is it due back?') }}</legend><div class="pil radio">@foreach ([0 => __('Today'), 1 => __('Tomorrow'), 3 => __('3 days'), 7 => __('One week')] as $n => $t)<label><input type="radio" name="days" value="{{ $n }}" @checked((int) old('days', 3) === $n)>{{ $t }}</label>@endforeach</div></fieldset>
        <label class="medan" data-pinbox hidden>PIN<input type="password" name="pin" inputmode="numeric" maxlength="6" autocomplete="off"></label>
        <button class="btn utama besar" data-go>{{ __('Borrow') }}</button></form>
@elseif ($item && $item->openLoan)
    <div class="kn-siap"><x-face :u="$item->openLoan->user" s="130" /><h2>{{ __('With :user', ['user' => $item->openLoan->user->name]) }}</h2><p class="{{ $item->openLoan->isLate() ? 'merah' : '' }}">{{ $item->openLoan->dueText() }}</p>
    <form method="post" action="{{ route('kiosk.return', $kiosk) }}">@csrf<input type="hidden" name="item" value="{{ $item->id }}">@if ($item->meter !== null)<label class="medan">{{ __('Hour meter reading') }} <small>{{ __('(last :n)', ['n' => number_format($item->meter)]) }}</small><input type="number" name="meter" min="0" max="9999999" inputmode="numeric" value="{{ old('meter') }}"></label>@endif<button class="btn utama besar" name="condition" value="baik">{{ __('Return, in good condition') }}</button><button class="btn halus besar" name="condition" value="rosak">{{ __('Return, damaged') }}</button></form></div>
@elseif ($item)<div class="kn-siap"><h2>{{ ['servis' => __('This tool needs a service first'), 'hilang' => __('This tool is marked lost. Tell the admin you found it.'), 'simpan' => __('This tool is no longer in use')][$item->state()] ?? __('This tool is being repaired') }}</h2><a class="btn utama besar" href="{{ route('kiosk', $kiosk) }}">{{ __('Scan another tool') }}</a></div>
@else
    @if ($q !== '')<div class="mesej salah" role="alert"><x-ico n="rosak" /><p>{{ __('Could not find ":q". Try again or choose below.', ['q' => $q]) }}</p></div>@endif
    <h2>{{ __('Scan, or choose a tool') }}</h2>
    <div class="kn-alat">@forelse ($list as $i)<a href="{{ route('kiosk', ['kiosk' => $kiosk, 'q' => $i->code]) }}"><x-pic :i="$i" s="74" /><strong>{{ $i->name }}</strong><small>{{ $i->code }}</small>@if ($i->openLoan)<span class="{{ $i->openLoan->isLate() ? 'merah' : 'amber' }}">{{ $i->openLoan->user->name }}</span>@elseif ($i->blocked())<span class="merah">{{ __('Needs service') }}</span>@else<span class="hijau">{{ __('Available') }}</span>@endif</a>@empty<p class="tiada">{{ __('No tools here yet.') }}</p>@endforelse</div>
    <x-lang />
@endif
</main>
</body></html>
