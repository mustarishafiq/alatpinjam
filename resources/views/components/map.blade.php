@props(['map'])
@php($json = [
    'tiles' => config('app.map_tiles'), 'credit' => config('app.map_credit'),
    'places' => $map['places']->filter(fn ($p) => $p->lat !== null)->map(fn ($p) => ['name' => $p->name, 'at' => [$p->lat, $p->lng], 'free' => $p->free, 'kind' => $p->kind, 'url' => route('items', ['tempat' => $p->id])])->values(),
    'pins' => $map['pins']->map(fn ($p) => ['id' => $p['id'], 'at' => $p['at'], 'name' => $p['loan']->user->name, 'item' => $p['item']->name, 'late' => $p['loan']->isLate(), 'photo' => gambar($p['loan']->user->photo), 'ini' => $p['loan']->user->initials(), 'hue' => $p['loan']->user_id % 6])->values(),
])
<div class="peta" data-map="{{ json_encode($json) }}"><noscript>{{ __('The map needs JavaScript.') }}</noscript></div>
