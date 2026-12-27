<x-layout title="{{ __('Tool kits') }}" tab="kits" :back="route('items')">
@can('admin')<x-slot:actions><a class="btn utama" href="{{ route('kits.create') }}"><x-ico n="tambah" s="20" />{{ __('Add') }}</a></x-slot:actions>
@endcan
@if ($kits->isEmpty())<section class="kad belum"><i><x-ico n="set" s="34" /></i><h2>{{ __('No kits yet') }}</h2><p>{{ auth()->user()->isAdmin() ? __('Group tools that always travel together, and people can take them all at once.') : __('The admin has not made any kits yet.') }}</p></section>@endif
<div class="set-grid">
@foreach ($kits as $k)@php($n = $k->items->count())@php($ok = $k->ready())
<section class="kad set-kad"><a href="{{ route('kits.show', $k) }}"><span class="tindan">@foreach ($k->items->take($n > 4 ? 3 : 4) as $i)<x-pic :i="$i" s="64" class="s-{{ $i->state() }}" />@endforeach @if ($n > 4)<b>+{{ $n - 3 }}</b>@endif</span><span><h2>{{ $k->name }}</h2><b class="{{ $ok === $n && $n ? 'hijau' : 'amber' }}">{{ $k->readyText() }}</b></span></a>
<a class="btn {{ $ok ? 'lembut' : 'halus' }}" href="{{ route('kits.show', $k) }}{{ $ok ? '#borrow' : ($n ? '#book' : '') }}" aria-label="{{ $t = $ok ? __('Borrow') : ($n ? __('Book') : __('View')) }} {{ $k->name }}">{{ $t }}</a></section>
@endforeach
</div>
</x-layout>
