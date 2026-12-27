<x-layout title="{{ $item->exists ? __('Edit tool') : __('Add tool') }}" tab="items-form" :back="$item->exists ? route('items.show', $item) : route('items')">
<div class="sempit">
@unless ($item->exists)<a class="kad baris pintas" href="{{ route('import') }}"><i class="bulat hijau"><x-ico n="jadual" /></i><div class="isi"><strong>{{ __('Lots of tools?') }}</strong><span>{{ __('Add them all at once from Excel') }}</span></div><x-ico n="depan" /></a>@endunless
<form method="post" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" enctype="multipart/form-data" class="kad borang">@csrf @if ($item->exists) @method('put') @endif
    <label class="medan">{{ __('Tool name') }}<input name="name" required maxlength="80" value="{{ old('name', $item->name) }}" placeholder="{{ __('Example: Hammer') }}"></label>
    <fieldset class="pilih"><legend>{{ __('Picture') }}</legend><div class="ikon-pilih">
        <label><input type="radio" name="icon" value="" @checked(! old('icon', $item->icon))><span><x-ico n="kotak" s="30" w="1.6" /></span>{{ __('Other') }}</label>
        @foreach (App\Models\Item::ICONS as $k => $n)<label><input type="radio" name="icon" value="{{ $k }}" @checked(old('icon', $item->icon) === $k)><span><img src="{{ asset("img/alat/$k.webp") }}" alt=""></span>{{ __($n) }}</label>@endforeach
    </div></fieldset>
    <x-photo-input label="{{ $item->photo ? __('Change your photo') : __('Use your own photo') }}" />
    <div class="dua"><label class="medan">{{ __('Storage place') }}<select name="home_id"><option value="">{{ __('Not fixed yet') }}</option>@foreach ($places as $p)<option value="{{ $p->id }}" @selected((string) old('home_id', $item->home_id) === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></label>
    <label class="medan">{{ __('Shelf') }} <small>{{ __('(optional)') }}</small><input name="shelf" maxlength="40" value="{{ old('shelf', $item->shelf) }}" placeholder="{{ __('Example: Shelf B2') }}"></label></div>
    <div class="dua"><label class="medan">{{ __('Engraved code') }}<input name="code" maxlength="30" value="{{ old('code', $item->code) }}" placeholder="{{ __('Made for you') }}" autocapitalize="characters"></label>
    @unless ($item->exists)<label class="medan">{{ __('How many units?') }}<input type="number" name="count" min="1" max="50" value="{{ old('count', 1) }}" inputmode="numeric"></label>@else<label class="medan">{{ __('Serial no.') }}<input name="serial" maxlength="80" value="{{ old('serial', $item->serial) }}"></label>@endunless</div>
    @unless ($item->exists)<label class="medan">{{ __('Serial no.') }} <small>{{ __('(optional)') }}</small><input name="serial" maxlength="80" value="{{ old('serial') }}"></label>@endunless
    <label class="medan">{{ __('Purchase price') }} <small>{{ __('(RM, optional)') }}</small><input type="number" name="price" min="0" step="0.01" inputmode="decimal" value="{{ old('price', $item->price) }}"></label>
    <label class="medan">{{ __('Notes') }} <small>{{ __('(optional)') }}</small><textarea name="notes" rows="2" maxlength="1000">{{ old('notes', $item->notes) }}</textarea></label>
    @if ($item->exists)<label class="suis"><input type="checkbox" name="retire" value="1" @checked(old('retire', $item->status === 'retired'))><span>{{ __('Retire this tool') }}<small>{{ __('No longer in use. History is kept.') }}</small></span></label>@endif
    <button class="btn utama besar">{{ $item->exists ? __('Save') : __('Add tool') }}</button>
</form>
</div>
</x-layout>
