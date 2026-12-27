@props(['name' => 'due', 'def' => 3])
<fieldset class="pilih"><legend>Pulang bila?</legend>
    <div class="pil">
        @foreach ([0 => 'Hari ini', 1 => 'Esok', 3 => '3 hari', 7 => 'Seminggu'] as $n => $t)
        <button type="button" data-due="{{ today()->addDays($n)->toDateString() }}" aria-pressed="{{ $n === $def ? 'true' : 'false' }}">{{ $t }}</button>
        @endforeach
    </div>
    <input type="date" name="{{ $name }}" aria-label="Tarikh pulang" required min="{{ today()->toDateString() }}" value="{{ old($name, today()->addDays($def)->toDateString()) }}">
</fieldset>
