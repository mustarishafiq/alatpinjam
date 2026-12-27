@props(['i', 'loan' => null])
@php($loan ??= $i->openLoan)
@php($s = $loan ? ($loan->isLate() ? 'lewat' : 'dipinjam') : $i->state())
<a class="alat-kad s-{{ $s }}" href="{{ route('items.show', $i) }}"><span class="alat-gambar"><x-pic :i="$i" s="126" :lazy="true" />@if ($loan)<x-face :u="$loan->user" s="46" />@endif</span><span class="alat-teks"><strong>{{ $i->name }}</strong><small>{{ $i->code }}</small><b>{{ $loan ? $loan->dueText() : App\Models\Item::stateName($s) }}</b><span>{{ $loan ? $loan->user->name.', ' : '' }}{{ $i->place() }}</span></span></a>
