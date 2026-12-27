@props(['s'])
@php($t = ['lewat' => 'Lewat', 'dipinjam' => 'Dipinjam', 'ada' => 'Ada', 'dibaiki' => 'Dibaiki', 'servis' => 'Perlu servis', 'simpan' => 'Disimpan'])
<span class="chip c-{{ $s }}">{{ $t[$s] }}</span>
