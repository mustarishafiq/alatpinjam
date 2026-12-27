@props(['s'])
<span class="chip c-{{ $s }}">{{ App\Models\Item::stateName($s) }}</span>
