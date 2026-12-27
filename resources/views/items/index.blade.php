<x-layout title="{{ $place ? $place->name : 'Alat' }}" tab="items" :back="$place ? route('items') : null">
@can('admin')<x-slot:actions><a class="btn utama" href="{{ route('items.create') }}"><x-ico n="tambah" s="20" />Tambah</a></x-slot:actions>
@endcan
@if (! $place && ($kits || auth()->user()->isAdmin()))<a class="kad baris pintas" href="{{ route('kits') }}"><i class="bulat hijau"><x-ico n="set" /></i><div class="isi"><strong>Set alat</strong><span>{{ $kits ? "$kits set, ambil semua alat sekali gus" : 'Kumpul alat yang selalu dibawa bersama' }}</span></div><x-ico n="depan" /></a>@endif
<section class="kad rapat">
    <form class="cari garis hp"><x-ico n="cari" s="20" /><input name="cari" value="{{ request('cari') }}" aria-label="Cari alat atau orang" placeholder="Cari alat atau orang">@if ($state)<input type="hidden" name="status" value="{{ $state }}">@endif @if ($place)<input type="hidden" name="tempat" value="{{ $place->id }}">@endif</form>
    <nav class="tapis geser" aria-label="Tapis status">@foreach (App\Http\Controllers\ItemController::STATES as $k => $n)<a href="{{ route('items', array_filter(['status' => $k, 'cari' => request('cari'), 'tempat' => $place?->id])) }}" @if($state === $k) aria-current="true" @endif>{{ $n }}</a>@endforeach</nav>
    <div class="senarai dua-lajur">
    @forelse ($items as $i)
        <a class="baris" href="{{ route('items.show', $i) }}"><x-pic :i="$i" s="60" /><div class="isi"><strong>{{ $i->name }} <small>{{ $i->code }}</small></strong><span>{{ $i->openLoan ? $i->openLoan->user->name.', ' : '' }}{{ $i->place() }}</span>@if ($i->openLoan)<b class="{{ $i->openLoan->isLate() ? 'merah' : 'amber' }}">{{ $i->openLoan->dueText() }}</b>@endif</div><x-chip :s="$i->state()" /></a>
    @empty<p class="tiada">{{ request('cari') ? 'Tak jumpa. Cuba perkataan lain.' : 'Tak ada alat di sini.' }}</p>@endforelse
    </div>
    {{ $items->links('pager') }}
</section>
@can('admin')<p class="kaki"><a href="{{ route('import') }}">Import dari Excel</a><a href="{{ route('labels') }}">Cetak semua label</a><a href="{{ route('items', ['status' => 'simpan']) }}">Alat yang disimpan</a></p>@endcan
</x-layout>
