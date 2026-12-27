@props(['a'])
<div class="baris">
    <x-face :u="$a->user" /><div class="isi"><strong>{{ $a->user->name }} {{ $a->says() }}</strong><span>{{ bila($a->created_at) }}</span></div><x-pic :i="$a->item" s="42" />
</div>
