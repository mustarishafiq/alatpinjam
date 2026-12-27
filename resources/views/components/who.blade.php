@props(['people', 'label' => __('Who is it for?')])
@if ($people->isNotEmpty())
<label class="medan">{{ $label }}
    <select name="user_id">@foreach ($people as $p)<option value="{{ $p->id }}" @selected((int) old('user_id', auth()->id()) === $p->id)>{{ $p->id === auth()->id() ? __('Me (:p)', ['p' => $p->name]) : $p->name }}</option>@endforeach</select>
</label>
@endif
