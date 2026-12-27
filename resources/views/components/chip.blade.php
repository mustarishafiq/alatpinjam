@props(['s'])
@php($t = ['lewat' => __('Late'), 'dipinjam' => __('On loan'), 'ada' => __('Available'), 'dibaiki' => __('In repair'), 'hilang' => __('Lost'), 'servis' => __('Needs service'), 'simpan' => __('Retired')])
<span class="chip c-{{ $s }}">{{ $t[$s] }}</span>
