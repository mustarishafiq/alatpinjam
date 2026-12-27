<x-layout title="Notis" tab="notices" :back="route('home')">
<div class="sempit"><section class="kad senarai">
@forelse ($list as $n)<a class="baris {{ $n->read_at ? '' : 'baru' }}" href="{{ $n->url ?: '#' }}"><i class="bulat hijau"><x-ico n="loceng" s="20" /></i><div class="isi"><strong>{{ $n->text }}</strong><span>{{ bila($n->created_at) }}</span></div></a>
@empty<div class="belum"><i><x-ico n="loceng" s="34" /></i><h2>Belum ada notis</h2><p>Peringatan pulang, alat bertukar tangan dan alat yang kau tunggu akan muncul di sini.</p></div>@endforelse
</section></div>
</x-layout>
