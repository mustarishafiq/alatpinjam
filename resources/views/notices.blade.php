<x-layout title="Notis" tab="notices" :back="route('home')">
<div class="sempit"><section class="kad senarai">
@forelse ($list as $n)<a class="baris {{ $n->read_at ? '' : 'baru' }}" href="{{ $n->url ?: '#' }}"><i class="bulat hijau"><x-ico n="loceng" s="20" /></i><div class="isi"><strong>{{ $n->text }}</strong><span>{{ bila($n->created_at) }}</span></div></a>
@empty<p class="tiada">Tak ada notis.</p>@endforelse
</section></div>
</x-layout>
