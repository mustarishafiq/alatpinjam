<x-layout title="{{ __('Notices') }}" tab="notices" :back="route('home')">
<div class="sempit"><section class="kad senarai">
@forelse ($list as $n)<a class="baris {{ $n->read_at ? '' : 'baru' }}" href="{{ $n->url ?: '#' }}"><i class="bulat hijau"><x-ico n="loceng" s="20" /></i><div class="isi"><strong>{{ $n->text }}</strong><span>{{ bila($n->created_at) }}</span></div></a>
@empty<div class="belum"><i><x-ico n="loceng" s="34" /></i><h2>{{ __('No notices yet') }}</h2><p>{{ __('Return reminders, handovers and tools you are waiting for will show up here.') }}</p></div>@endforelse
</section></div>
</x-layout>
