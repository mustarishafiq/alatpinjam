@props(['i', 's' => 56])
<span {{ $attributes->class('pic') }} style="--s: {{ $s }}px">
@if ($i->photo)<img class="penuh" src="{{ gambar($i->photo) }}" alt="">
@elseif ($i->icon)<img src="{{ asset("img/alat/{$i->icon}.webp") }}" alt="">
@else<x-ico n="kotak" :s="(int) ($s * .5)" w="1.6" />@endif
</span>
