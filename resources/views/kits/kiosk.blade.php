{{-- Set alat pada tablet: pinjam, pulangkan, atau pilih antara keduanya. --}}
@php($ok = $kit->ready())
@php($held = $kit->openLoans->groupBy('user_id'))
@php($holder = $held->get((int) request('holder')) ?? ($ok === 0 && $held->count() === 1 ? $held->first() : null))
@if ($holder)@php($u = $holder->first()->user)
<form method="post" action="{{ route('kiosk.kit.return', $kiosk) }}" class="borang" data-bilang>@csrf<input type="hidden" name="kit" value="{{ $kit->id }}"><input type="hidden" name="holder" value="{{ $u->id }}">
    <div class="kn-siapa"><x-face :u="$u" s="64" /><div><h2>{{ __('With :user', ['user' => $u->name]) }}</h2><p class="{{ $holder->contains(fn ($l) => $l->isLate()) ? 'merah' : '' }}">{{ $holder->sortBy('due_on')->first()->dueText() }}</p></div></div>
    <x-kit-return :loans="$holder" :who="$u->name" />
    <button class="btn utama besar" data-n-alat="{{ __('Return # tool|Return # tools') }}">{{ __('Return tool') }}</button></form>
@elseif ($held->isNotEmpty() && ! ($ok && request('do') === 'borrow'))
<h2>{{ __('What do you want to do?') }}</h2>
<div class="kn-pilih">@foreach ($held as $loans)@php($u = $loans->first()->user)
<a href="{{ route('kiosk', ['kiosk' => $kiosk, 'q' => $kit->tag, 'holder' => $u->id]) }}"><x-face :u="$u" s="60" /><span><strong>{{ __('Return tools of :u', ['u' => $u->name]) }}</strong>{{ trans_choice(':n tool|:n tools', $loans->count(), ['n' => $loans->count()]) }}</span></a>
@endforeach @if ($ok)<a href="{{ route('kiosk', ['kiosk' => $kiosk, 'q' => $kit->tag, 'do' => 'borrow']) }}"><i><x-ico n="ambil" s="28" /></i><span><strong>{{ __('Borrow') }}</strong>{{ __(':ok of :n tools available', ['ok' => $ok, 'n' => $kit->items->count()]) }}</span></a>@endif</div>
@elseif ($ok)@php($old = old('items'))
<form method="post" action="{{ route('kiosk.kit.take', $kiosk) }}" class="borang" data-kioskform>@csrf<input type="hidden" name="kit" value="{{ $kit->id }}">
    <x-kiosk-who :people="$people" />
    <fieldset class="pilih"><legend>{{ __('Tools to take') }}</legend><div class="kn-orang kn-tanda">
    @foreach ($kit->items->sortBy(fn ($i) => $i->state() !== 'ada') as $i)
    @if ($i->state() === 'ada')<label><input type="checkbox" name="items[]" value="{{ $i->id }}" data-tempah="{{ $i->bookings->map(fn ($b) => [$b->user_id, $b->starts_on->toDateString(), $b->says()])->toJson() }}" @checked($old === null || in_array($i->id, $old))><i><x-ico n="ok" s="14" w="3" /></i><x-pic :i="$i" s="60" /><span>{{ $i->name }}</span><small>{{ $i->code }}</small><small class="merah" data-sebab hidden></small></label>
    @else<div><x-pic :i="$i" s="60" /><span>{{ $i->name }}</span><small>{{ $i->code }}</small><small>{{ $i->openLoan ? __('With :user', ['user' => $i->openLoan->user->name]) : __('Cannot be taken') }}</small></div>@endif
    @endforeach</div></fieldset>
    <x-kiosk-trip :places="$places" /></form>
@else<div class="kn-siap"><h2>{{ $kit->readyText() }}</h2>@foreach ($kit->items as $i)<p>{{ $i->name }} {{ $i->code }}: {{ $i->openLoan ? __('With :user', ['user' => $i->openLoan->user->name]) : __('Cannot be taken') }}</p>@endforeach<a class="btn utama besar" href="{{ route('kiosk', $kiosk) }}">{{ __('Scan another tool') }}</a></div>
@endif
