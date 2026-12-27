@props(['loans', 'who'])
@php($old = old('items'))
<fieldset class="tanda-senarai tanda-pulang"><legend>{{ __('What came back?') }}</legend><p class="petua">{{ __('Untick anything left behind. It stays with :u.', ['u' => $who]) }}</p>
    @foreach ($loans as $l)@php($i = $l->item)
    <div class="baris pilih-baris"><input type="checkbox" name="items[]" value="{{ $i->id }}" id="p{{ $i->id }}" data-ada @checked($old === null || in_array($i->id, $old))><x-pic :i="$i" s="44" /><label class="isi" for="p{{ $i->id }}"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong></label><label class="suis"><input type="checkbox" name="broken[]" value="{{ $i->id }}" @checked(in_array($i->id, old('broken', [])))><span>{{ __('Broken') }}</span></label>
    @if ($i->meter !== null)<label class="medan meter">{{ __('Hour meter') }} <small>{{ __('(last :n)', ['n' => number_format($i->meter)]) }}</small><input type="number" name="meter[{{ $i->id }}]" min="0" max="9999999" inputmode="numeric" value="{{ old("meter.{$i->id}") }}"></label>@endif</div>
    @endforeach</fieldset>
