@props(['i', 's' => 56, 'lazy' => false])
<span {{ $attributes->class('pic') }} style="--s: {{ $s }}px">
@if ($i->photo)<img class="penuh" src="{{ gambar($i->photo) }}" alt="" @if($lazy) loading="lazy" @endif>
@elseif ($i->icon)<img src="{{ asset("img/alat/{$i->icon}.webp") }}" alt="" @if($lazy) loading="lazy" @endif>
@else<x-ico n="kotak" :s="(int) ($s * .5)" w="1.6" />@endif
</span>
