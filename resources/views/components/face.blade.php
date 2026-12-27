@props(['u', 's' => 44])
@if ($u?->photo)
<img {{ $attributes->class('face') }} src="{{ gambar($u->photo) }}" alt="{{ $u->name }}" style="--s: {{ $s }}px">
@else
<span {{ $attributes->class(['face', 'h'.(($u?->id ?? 0) % 6)]) }} role="img" aria-label="{{ $u?->name ?? __('None') }}" style="--s: {{ $s }}px">{{ $u?->initials() ?? '?' }}</span>
@endif
