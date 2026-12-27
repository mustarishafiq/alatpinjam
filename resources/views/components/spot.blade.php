@props(['item', 'loan' => null])
@php($at = $item->point())
@php($json = $at ? ['tiles' => config('app.map_tiles'), 'credit' => config('app.map_credit'),
    'places' => $loan ? [] : [['name' => $item->location?->name ?? $item->name, 'at' => $at, 'free' => 0]],
    'pins' => $loan ? [['id' => $item->id, 'at' => $at, 'name' => $loan->user->name, 'item' => $item->name, 'late' => $loan->isLate(), 'photo' => gambar($loan->user->photo), 'ini' => $loan->user->initials(), 'hue' => $loan->user_id % 6]] : []] : null)
<section {{ $attributes->class('kad tempat-alat') }}>
    @if ($at)<div class="peta" data-map="{{ json_encode($json) }}" data-diam aria-hidden="true"></div>@endif
    <div class="tempat-teks">@unless ($at)<i class="bulat hijau"><x-ico n="peta" /></i>@endunless<div class="isi"><strong>{{ $item->place() }}</strong><span>{{ $loan ? __('Taken') : __('Recorded') }}: {{ $loan ? bila($loan->taken_at) : ($item->seen_at ? bila($item->seen_at) : __('No history yet.')) }}</span></div>@if ($at)<a class="btn lembut" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ $at[0] }},{{ $at[1] }}"><x-ico n="arah" s="20" />{{ __('Directions') }}</a>@endif</div>
</section>
