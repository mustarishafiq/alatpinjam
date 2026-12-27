@php($me = auth()->user())
@php($mine = $loan && $loan->user_id === $me->id)
@php($s = $item->state())
<x-layout title="{{ $item->name }}" tab="items-show" :back="route('items')">
@can('admin')<x-slot:actions><a class="bulat" href="{{ route('items.edit', $item) }}" aria-label="{{ __('Edit :item', ['item' => $item->name]) }}"><x-ico n="ubah" /></a></x-slot:actions>
@endcan
<div class="butir">
<section class="kad butir-atas">
    <div class="butir-gambar"><x-pic :i="$item" s="220" /></div>
    <div class="butir-isi">
        <div class="butir-kod"><span>{{ $item->code }}</span><x-chip :s="$s" /></div>
        <h2>{{ match ($s) { 'ada' => __('Ready to take'), 'dibaiki' => __('Being repaired'), 'simpan' => __('Put away'), 'servis' => __('Needs a service first'), 'hilang' => __('Not found'), default => __('With :x', ['x' => ($mine ? __('you') : $loan->user->name)]) } }}</h2>
        @if ($loan)
        <div class="baris"><x-face :u="$loan->user" s="50" /><div class="isi"><strong>{{ $loan->user->name }}</strong><b class="{{ $loan->isLate() ? 'merah' : 'hijau' }}">{{ $loan->dueText() }}</b></div></div>
        @endif
        <dl>
            <div><dt>{{ $loan ? __('Last location') : __('Location') }}</dt><dd>{{ $item->place() }}@if ($item->lat) <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $item->lat }},{{ $item->lng }}">GPS</a>@endif</dd></div>
            @if ($loan)<div><dt>{{ __('Taken') }}</dt><dd>{{ bila($loan->taken_at) }}</dd></div>@if ($loan->purpose)<div><dt>{{ __('For') }}</dt><dd>{{ $loan->purpose }}</dd></div>@endif
            @elseif ($item->seen_at)<div><dt>{{ __('Recorded') }}</dt><dd>{{ bila($item->seen_at) }}</dd></div>@endif
            @if ($item->home && $item->home_id !== $item->location_id)<div><dt>{{ __('Storage place') }}</dt><dd>{{ $item->home->name }}{{ $item->shelf ? ", {$item->shelf}" : '' }}</dd></div>@endif
            @if ($item->kits->isNotEmpty())<div><dt>{{ __('In kit') }}</dt><dd>@foreach ($item->kits as $k)<a href="{{ route('kits.show', $k) }}">{{ $k->name }}</a>{{ $loop->last ? '' : ', ' }}@endforeach</dd></div>@endif
            @if ($item->serial)<div><dt>{{ __('Serial no.') }}</dt><dd>{{ $item->serial }}</dd></div>@endif
            @if ($item->price !== null && $me->isAdmin())<div><dt>{{ __('Purchase price') }}</dt><dd>RM{{ number_format($item->price, 2) }}</dd></div>@endif
            @if ($item->notes)<div><dt>{{ __('Notes') }}</dt><dd>{{ $item->notes }}</dd></div>@endif
        </dl>
        <div class="aksi">
        @if ($s === 'ada')<button type="button" class="btn utama besar" data-open="borrow"><x-ico n="ambil" />{{ __('Borrow') }}</button>
        @elseif ($mine)<button type="button" class="btn utama besar" data-open="return"><x-ico n="pulang" />{{ __('Return tool') }}</button>
        @elseif ($loan)<button type="button" class="btn utama besar" data-open="take-over"><x-ico n="tukar" />{{ __('Take over') }}</button>
            <div class="dua">@if ($loan->user->phone)<a class="btn lembut" href="tel:{{ preg_replace('/[^0-9+]/', '', $loan->user->phone) }}"><x-ico n="tel" s="20" />{{ __('Phone') }}</a><a class="btn lembut" target="_blank" rel="noopener" href="https://wa.me/{{ $loan->user->waNumber() }}?text={{ rawurlencode(__('Hi :user, could you return :item (:code)? :duetext.', ['user' => $loan->user->name, 'item' => $item->name, 'code' => $item->code, 'duetext' => $loan->dueText()])) }}"><x-ico n="wa" s="20" />WhatsApp</a>@endif
            <form method="post" action="{{ route('remind', $item) }}">@csrf<button class="btn lembut"><x-ico n="loceng" s="20" />{{ __('Remind') }}</button></form>
            <form method="post" action="{{ route('wait', $item) }}">@csrf<button class="btn lembut">{{ $waiting ? __('Leave the queue') : __('I need it next') }}</button></form></div>
            @can('admin')<button type="button" class="btn halus" data-open="return">{{ __('Record return') }}</button>@endcan
        @elseif ($s === 'dibaiki')@can('admin')<form method="post" action="{{ route('fixed', $item) }}">@csrf<button class="btn utama besar"><x-ico n="ok" />{{ __('Repair finished') }}</button></form>@endcan
        @endif
        @if ($s === 'hilang')<p class="petua">{{ __('Marked lost :lcfirst. If you found it, record where it is now.', ['lcfirst' => lcfirst(bila($item->lost_at))]) }}</p><button type="button" class="btn utama besar" data-open="location"><x-ico n="ok" />{{ __('Found it') }}</button>@endif
        @if ($s === 'servis')<p class="petua">{{ __('This tool cannot be borrowed until it is serviced.') }}</p>@can('admin')<button type="button" class="btn utama besar" data-open="servis"><x-ico n="servis" />{{ __('Record service') }}</button>@endcan @endif
        @if (! in_array($s, ['simpan', 'hilang']))<div class="dua"><button type="button" class="btn halus" data-open="location"><x-ico n="peta" s="20" />{{ __('Update location') }}</button>@if ($s === 'ada' || $s === 'servis')<button type="button" class="btn halus" data-open="broken"><x-ico n="rosak" s="20" />{{ __('Report damage') }}</button>@endif</div>@endif
        </div>
    </div>
</section>
@if ($item->bookings->isNotEmpty())
<section class="kad"><h2>{{ __('Bookings') }}</h2>@foreach ($item->bookings as $b)<div class="baris"><x-face :u="$b->user" /><div class="isi"><strong>{{ $b->user->name }}</strong><span>{{ tarikh($b->starts_on) }}{{ $b->starts_on->eq($b->ends_on) ? '' : __(' to :date', ['date' => tarikh($b->ends_on)]) }}{{ $b->kit ? ', '.$b->kit->name : '' }}</span></div>@if ($b->user_id === $me->id || $me->isAdmin())<form method="post" action="{{ route('unbook', $b) }}">@csrf @method('delete')<button class="btn halus">{{ __('Cancel') }}</button></form>@endif</div>@endforeach</section>
@endif
@include('items.service')
<section class="kad"><h2>{{ __('History') }}</h2>
    @forelse ($history as $a)<div class="baris"><x-face :u="$a->user" /><div class="isi"><strong>{{ $a->user->name }} {{ $a->says(true) }}</strong><span>{{ bila($a->created_at) }}</span>@if ($a->note)<p>{{ $a->note }}</p>@endif</div>@if ($a->photo)<a href="{{ gambar($a->photo) }}" target="_blank" rel="noopener"><img class="kecil-img" src="{{ gambar($a->photo) }}" alt="{{ __('Proof photo') }}" loading="lazy"></a>@endif</div>@empty<p class="tiada">{{ __('Never borrowed.') }}</p>@endforelse
</section>
@can('admin')
<section class="kad tag-kad" id="tag"><h2>{{ __('Tag') }}</h2>
    <div class="tag-isi">@if ($qr)<div class="qr">{!! $qr !!}</div>@endif<div><p>{{ __('Engrave or paint') }} <strong>{{ $item->code }}</strong> {{ __('on the tool. This code stays even if the tag is lost.') }}</p>
    @if ($item->tags->where('ours', false)->count())<p>{{ trans_choice(':n other tag or barcode is paired.|:n other tags or barcodes are paired.', $item->tags->where('ours', false)->count(), ['n' => $item->tags->where('ours', false)->count()]) }}</p>@endif
    <div class="dua"><a class="btn lembut" href="{{ route('labels', ['id' => $item->id]) }}">{{ __('Print label') }}</a>@if ($t = $item->tags->firstWhere('ours', true))<button type="button" class="btn lembut" data-nfc="{{ $t->url() }}" hidden>{{ __('Write to NFC') }}</button><button type="button" class="btn lembut" data-copy="{{ $t->url() }}">{{ __('Copy NFC link') }}</button>@endif
    <form method="post" action="{{ route('tags.new', $item) }}" data-confirm="{{ __('The old tag will stop working. Replace it now?') }}">@csrf<button class="btn halus">{{ __('Replace tag') }}</button></form></div><p class="petua" data-nfcmsg></p></div></div>
</section>
@endcan
</div>
@if ($s === 'ada')
<x-panel id="borrow" title="{{ __('Borrow :item', ['item' => $item->name]) }}"><form method="post" action="{{ route('take', $item) }}" enctype="multipart/form-data">@csrf
    <x-who :people="$people" /><x-place-select :places="$places" /><x-due />
    <label class="medan">{{ __('What for?') }} <small>{{ __('(optional)') }}</small><input name="purpose" maxlength="120" value="{{ old('purpose') }}" placeholder="{{ __('Example: hanging a door') }}"></label>
    <x-photo-input label="{{ __('Take a photo of its condition') }}" /><x-gps />
    <button class="btn utama besar">{{ __('Borrow') }}</button></form></x-panel>
@endif
@if ($s === 'ada' || $s === 'servis')
<x-panel id="broken" title="{{ __('Report damage') }}"><form method="post" action="{{ route('broken', $item) }}" enctype="multipart/form-data">@csrf
    <label class="medan">{{ __('What is damaged?') }}<textarea name="note" required maxlength="500" rows="3">{{ old('note') }}</textarea></label><x-photo-input label="{{ __('Add photo') }}" /><button class="btn bahaya besar">{{ __('Send report') }}</button></form></x-panel>
@endif
@if ($loan && ! $mine)
<x-panel id="take-over" title="{{ __('Take over :item', ['item' => $item->name]) }}"><form method="post" action="{{ route('handover', $item) }}" enctype="multipart/form-data">@csrf
    <p>{{ __('Use this when :user has handed the tool straight to you.', ['user' => $loan->user->name]) }}</p>
    <x-who :people="$people->where('id', '!=', $loan->user_id)" /><x-place-select :places="$places" :value="$loan->location_id" /><x-due /><x-photo-input label="{{ __('Take a photo of its condition') }}" /><x-gps />
    <button class="btn utama besar">{{ __('Take over') }}</button></form></x-panel>
@endif
@if ($loan && ($mine || $me->isAdmin()))
<x-panel id="return" title="{{ __('Return :item', ['item' => $item->name]) }}"><form method="post" action="{{ route('return', $item) }}" enctype="multipart/form-data">@csrf
    <x-place-select :places="$places" :value="$item->home_id" label="{{ __('Where are you putting it?') }}" empty="{{ __('Its storage place') }}" />
    <fieldset class="pilih"><legend>{{ __('Condition') }}</legend><div class="pil radio"><label><input type="radio" name="condition" value="baik" checked>{{ __('Good') }}</label><label><input type="radio" name="condition" value="rosak">{{ __('Damaged') }}</label></div></fieldset>
    @if ($item->meter !== null)<label class="medan">{{ __('Hour meter reading') }} <small>{{ __('(last :n)', ['n' => number_format($item->meter)]) }}</small><input type="number" name="meter" min="0" max="9999999" inputmode="numeric" value="{{ old('meter') }}"></label>@endif
    <label class="medan">{{ __('Notes') }} <small>{{ __('(optional)') }}</small><input name="note" maxlength="500" value="{{ old('note') }}"></label><x-photo-input label="{{ __('Take a photo') }}" />
    <button class="btn utama besar">{{ __('Return tool') }}</button></form></x-panel>
@endif
<x-panel id="location" title="{{ __('Update location') }}"><form method="post" action="{{ route('move', $item) }}" enctype="multipart/form-data">@csrf
    <x-place-select :places="$places" :value="$item->location_id" label="{{ __('Where is the tool?') }}" empty="{{ __('Somewhere else') }}" /><x-gps /><label class="medan">{{ __('Notes') }} <small>{{ __('(optional)') }}</small><input name="note" maxlength="500"></label><x-photo-input label="{{ __('Add photo') }}" />
    <button class="btn utama besar">{{ __('Save location') }}</button></form></x-panel>
</x-layout>
