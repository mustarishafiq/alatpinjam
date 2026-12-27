@php($me = auth()->user())
@php($ok = $kit->ready())
@php($old = old('items'))
@php($now = $booked->first(fn ($g) => $g[0]->user_id === $me->id && $g[0]->starts_on->lte(today())))
<x-layout title="{{ $kit->name }}" tab="kits-show" :back="route('kits')">
@can('admin')<x-slot:actions><a class="bulat" href="{{ route('kits.edit', $kit) }}" aria-label="{{ __('Edit :kit', ['kit' => $kit->name]) }}"><x-ico n="ubah" /></a></x-slot:actions>
@endcan
<div class="set">
<section class="kad set-atas">
    <div><h2>{{ $kit->readyText() }}</h2>@if ($kit->notes)<p>{{ $kit->notes }}</p>@endif</div>
    @foreach ($held as $loans)@php($u = $loans->first()->user)@php($first = $loans->sortBy('due_on')->first())
    <div class="baris"><x-face :u="$u" s="50" /><div class="isi"><strong>{{ $u->is($me) ? trans_choice('You have :n tool|You have :n tools', $loans->count(), ['n' => $loans->count()]) : trans_choice(':u has :n tool|:u has :n tools', $loans->count(), ['u' => $u->name, 'n' => $loans->count()]) }}</strong><b class="{{ $first->isLate() ? 'merah' : 'hijau' }}">{{ $first->dueText() }}</b></div>@if ($u->is($me) || $me->isAdmin())<button type="button" class="btn {{ $u->is($me) ? 'utama' : 'lembut' }}" data-open="return-{{ $u->id }}" aria-label="{{ __('Return tools of :u', ['u' => $u->name]) }}">{{ __('Return') }}</button>@endif</div>
    @endforeach
    @if ($ok)<button type="button" class="btn {{ $held->has($me->id) ? 'lembut' : 'utama' }} besar" data-open="borrow"><x-ico n="ambil" />{{ $ok === $kit->items->count() ? __('Borrow all') : trans_choice('Borrow the :ok available tool|Borrow the :ok available tools', $ok, ['ok' => $ok]) }}</button>@endif
    @if ($kit->items->isNotEmpty())<button type="button" class="btn lembut besar" data-open="book"><x-ico n="kal" />{{ __('Book kit') }}</button>@endif
</section>
<section class="kad"><h2>{{ __('In this kit') }}</h2><div class="senarai">
@foreach ($kit->items as $i)<a class="baris" href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="52" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->openLoan ? $i->openLoan->user->name.', ' : '' }}{{ $i->place() }}</span></div><x-chip :s="$i->state()" /></a>@endforeach
</div></section>
@if ($booked->isNotEmpty())<section class="kad" id="bookings"><h2>{{ __('Bookings') }}</h2><div class="senarai">
@foreach ($booked as $g)@php($b = $g[0])
<div class="baris"><x-face :u="$b->user" s="46" /><div class="isi"><strong>{{ $b->user->is($me) ? __('You') : $b->user->name }}</strong><span>{{ tarikh($b->starts_on) }}{{ $b->starts_on->eq($b->ends_on) ? '' : __(' to :date', ['date' => tarikh($b->ends_on)]) }}{{ $b->location ? ', '.$b->location->name : '' }}</span><span>{{ trans_choice(':n tool|:n tools', $g->count(), ['n' => $g->count()]) }}</span></div>@if ($b->user_id === $me->id || $me->isAdmin())<form method="post" action="{{ route('unbook', $b) }}" data-confirm="{{ __('Cancel this booking?') }}">@csrf @method('delete')<input type="hidden" name="all" value="1"><button class="btn halus" aria-label="{{ __('Cancel booking') }}, {{ $b->user->name }}">{{ __('Cancel') }}</button></form>@endif</div>
@endforeach</div></section>@endif
@if ($qr)<section class="kad tag-kad"><h2>{{ __('Kit QR') }}</h2><div class="tag-isi"><div class="qr">{!! $qr !!}</div><div><p>{{ __('Stick it on the box. One scan to borrow or return everything.') }}</p><div class="dua"><a class="btn lembut" href="{{ route('kits.label', $kit) }}">{{ __('Print label') }}</a><button type="button" class="btn lembut" data-nfc="{{ $kit->url() }}" hidden>{{ __('Write to NFC') }}</button></div><p class="petua" data-nfcmsg></p></div></div></section>@endif
</div>
@if ($ok)
<x-panel id="borrow" title="{{ __('Borrow :kit', ['kit' => $kit->name]) }}"><form method="post" action="{{ route('kits.take', $kit) }}" enctype="multipart/form-data" data-bilang>@csrf
    <fieldset class="tanda-senarai"><legend>{{ __('Tools to take') }}</legend>
    @foreach ($kit->items->sortBy(fn ($i) => $i->state() !== 'ada') as $i)
    @if ($i->state() === 'ada')@php($b = $i->bookings->first(fn ($b) => $b->user_id !== $me->id))
    <label class="baris pilih-baris"><input type="checkbox" name="items[]" value="{{ $i->id }}" data-ada @checked($old === null ? ($now ? $now->contains('item_id', $i->id) : ! $b || $b->starts_on->gt(today()->addDays(3))) : in_array($i->id, $old))><x-pic :i="$i" s="44" /><span class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong>@if ($b)<b class="amber">{{ __(':user booked :date', ['user' => $b->user->name, 'date' => tarikh($b->starts_on)]) }}</b>@else<span>{{ $i->place() }}</span>@endif</span></label>
    @else<div class="baris tak-ada"><x-pic :i="$i" s="44" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->openLoan ? __('With :user', ['user' => $i->openLoan->user->name]) : __('Cannot be taken') }}</span></div><x-chip :s="$i->state()" /></div>@endif
    @endforeach</fieldset>
    <x-who :people="$people" /><x-place-select :places="$places" :value="$now ? $now[0]->location_id : null" /><x-due :def="$now ? (int) today()->diffInDays($now[0]->ends_on) : 3" />
    <label class="medan">{{ __('What for?') }} <small>{{ __('(optional)') }}</small><input name="purpose" maxlength="120" value="{{ old('purpose') }}" placeholder="{{ __('Example: hanging a door') }}"></label>
    <x-photo-input label="{{ __('Take a photo of its condition') }}" /><x-gps />
    <button class="btn utama besar" data-n-alat="{{ __('Borrow # tool|Borrow # tools') }}">{{ __('Borrow') }}</button></form></x-panel>
@endif
@if ($kit->items->isNotEmpty())
<x-panel id="book" title="{{ __('Book :kit', ['kit' => $kit->name]) }}"><form method="post" action="{{ route('kits.book', $kit) }}" data-bilang data-tempahset>@csrf
    <div class="dua"><label class="medan">{{ __('From') }}<input type="date" name="from" required min="{{ today()->toDateString() }}" value="{{ old('from', today()->addDay()->toDateString()) }}"></label><label class="medan">{{ __('To') }}<input type="date" name="to" required min="{{ today()->toDateString() }}" value="{{ old('to', today()->addDays(2)->toDateString()) }}"></label></div>
    <fieldset class="tanda-senarai"><legend>{{ __('Tools to book') }}</legend>
    @foreach ($kit->items as $i)
    @if ($i->lost_at)<div class="baris tak-ada"><x-pic :i="$i" s="44" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong></div><x-chip s="hilang" /></div>
    @else<label class="baris pilih-baris"><input type="checkbox" name="items[]" value="{{ $i->id }}" data-ada data-sibuk="{{ json_encode($busy[$i->id]) }}" @checked($old === null || in_array($i->id, $old))><x-pic :i="$i" s="44" /><span class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><b class="merah" data-sebab hidden></b>@if ($i->status === 'repair')<span>{{ __('In repair') }}</span>@endif</span></label>@endif
    @endforeach</fieldset>
    <x-who :people="$people" /><x-place-select :places="$places" />
    <button class="btn utama besar" data-n-alat="{{ __('Book # tool|Book # tools') }}">{{ __('Book') }}</button></form></x-panel>
@endif
@foreach ($held as $loans)@php($u = $loans->first()->user)@continue(! $u->is($me) && ! $me->isAdmin())
<x-panel id="return-{{ $u->id }}" title="{{ __('Return :kit', ['kit' => $kit->name]) }}"><form method="post" action="{{ route('kits.return', $kit) }}" enctype="multipart/form-data" data-bilang>@csrf<input type="hidden" name="holder" value="{{ $u->id }}">
    <fieldset class="tanda-senarai tanda-pulang"><legend>{{ __('What came back?') }}</legend><p class="petua">{{ __('Untick anything left behind. It stays with :u.', ['u' => $u->is($me) ? __('you') : $u->name]) }}</p>
    @foreach ($loans as $l)@php($i = $l->item)
    <div class="baris pilih-baris"><input type="checkbox" name="items[]" value="{{ $i->id }}" id="p{{ $i->id }}" data-ada @checked($old === null || in_array($i->id, $old))><x-pic :i="$i" s="44" /><label class="isi" for="p{{ $i->id }}"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong></label><label class="suis"><input type="checkbox" name="broken[]" value="{{ $i->id }}" @checked(in_array($i->id, old('broken', [])))><span>{{ __('Broken') }}</span></label>
    @if ($i->meter !== null)<label class="medan meter">{{ __('Hour meter') }} <small>{{ __('(last :n)', ['n' => number_format($i->meter)]) }}</small><input type="number" name="meter[{{ $i->id }}]" min="0" max="9999999" inputmode="numeric" value="{{ old("meter.{$i->id}") }}"></label>@endif</div>
    @endforeach</fieldset>
    <x-place-select :places="$places" label="{{ __('Where are you putting it?') }}" empty="{{ __('Its storage place') }}" />
    <label class="medan">{{ __('Notes') }} <small>{{ __('(optional)') }}</small><input name="note" maxlength="500" value="{{ old('note') }}"></label><x-photo-input label="{{ __('Take a photo') }}" />
    <button class="btn utama besar" data-n-alat="{{ __('Return # tool|Return # tools') }}">{{ __('Return tool') }}</button></form></x-panel>
@endforeach
</x-layout>
