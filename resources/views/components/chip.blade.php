@props(['s'])
@php($t = ['lewat' => 'Lewat', 'dipinjam' => 'Dipinjam', 'ada' => 'Ada', 'dibaiki' => 'Dibaiki', 'simpan' => 'Disimpan'])
<span class="chip c-{{ $s }}">{{ $t[$s] }}</span>
