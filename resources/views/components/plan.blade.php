@props(['p'])
@php($st = $p->stage($p->item->meter))
<a class="baris" href="{{ route('items.show', $p->item_id) }}#service-card"><x-pic :i="$p->item" s="52" /><div class="isi"><strong>{{ $p->item->name }} <small>{{ $p->item->code }}</small></strong><span>{{ $p->name }}</span><b class="{{ ['due' => 'merah', 'soon' => 'amber'][$st] ?? 'hijau' }}">{{ $p->dueText($p->item->meter) }}</b></div><x-ico n="depan" s="20" /></a>
