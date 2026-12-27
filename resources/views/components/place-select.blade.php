@props(['places', 'label' => 'Bawa ke mana?', 'value' => null, 'empty' => 'Belum pasti'])
<label class="medan">{{ $label }}
    <select name="location_id"><option value="">{{ $empty }}</option>@foreach ($places as $p)<option value="{{ $p->id }}" @selected((string) old('location_id', $value) === (string) $p->id)>{{ $p->name }}</option>@endforeach</select>
</label>
