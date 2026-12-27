@props(['name' => 'due', 'def' => 3])
<fieldset class="pilih"><legend>{{ __('When is it due back?') }}</legend>
    <div class="pil">
        @foreach ([0 => __('Today'), 1 => __('Tomorrow'), 3 => __('3 days'), 7 => __('One week')] as $n => $t)
        <button type="button" data-due="{{ today()->addDays($n)->toDateString() }}" aria-pressed="{{ $n === $def ? 'true' : 'false' }}">{{ $t }}</button>
        @endforeach
    </div>
    <input type="date" name="{{ $name }}" aria-label="{{ __('Return date') }}" required min="{{ today()->toDateString() }}" value="{{ old($name, today()->addDays($def)->toDateString()) }}">
</fieldset>
