<x-layout title="Set alat" tab="kits" :back="route('items')">
@can('admin')<x-slot:actions><a class="btn utama" href="{{ route('kits.create') }}"><x-ico n="tambah" s="20" />Tambah</a></x-slot:actions>
@endcan
@if ($kits->isEmpty())<section class="kad belum"><i><x-ico n="set" s="34" /></i><h2>Belum ada set</h2><p>{{ auth()->user()->isAdmin() ? 'Kumpul alat yang selalu dibawa bersama, dan orang boleh ambil semuanya sekali gus.' : 'Admin belum buat set alat.' }}</p></section>@endif
<div class="set-grid">
@foreach ($kits as $k)@php($n = $k->items->count())@php($ok = $k->ready())
<section class="kad set-kad"><a href="{{ route('kits.show', $k) }}"><span class="tindan">@foreach ($k->items->take($n > 4 ? 3 : 4) as $i)<x-pic :i="$i" s="64" />@endforeach @if ($n > 4)<b>+{{ $n - 3 }}</b>@endif</span><span><h2>{{ $k->name }}</h2><b class="{{ $ok === $n && $n ? 'hijau' : 'amber' }}">{{ $k->readyText() }}</b></span></a>
<a class="btn {{ $ok ? 'lembut' : 'halus' }}" href="{{ route('kits.show', $k) }}{{ $ok ? '#ambil' : '' }}" aria-label="{{ $ok ? 'Ambil' : 'Lihat' }} {{ $k->name }}">{{ $ok ? 'Ambil' : 'Lihat' }}</a></section>
@endforeach
</div>
</x-layout>
