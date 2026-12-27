@props(['kit', 's' => 74])
<span class="pic set-pic" style="--s: {{ $s }}px">@foreach ($kit->items->take(4) as $i)<x-pic :i="$i" :s="(int) ($s * .46)" />@endforeach</span>
