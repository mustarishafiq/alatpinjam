@props(['places', 'label' => __('Where is it going?'), 'value' => null, 'empty' => __('Not sure yet')])
<label class="medan">{{ $label }}
    <select name="location_id"><option value="">{{ $empty }}</option>@foreach ($places as $p)<option value="{{ $p->id }}" @selected((string) old('location_id', $value) === (string) $p->id)>{{ $p->name }}</option>@endforeach</select>
</label>
