<x-layout title="{{ __('Activity') }}" tab="feed">
<div class="sempit">
@if ($out->isNotEmpty())
<section class="kad cerita geser" aria-label="{{ __('People holding tools') }}">
    @foreach ($out as $l)<a href="{{ route('items.show', $l->item) }}"><span class="gelang {{ $l->isLate() ? 'merah' : ($l->due_on->isToday() ? 'amber' : '') }}"><x-face :u="$l->user" s="58" /><x-pic :i="$l->item" s="28" /></span>{{ \Illuminate\Support\Str::before($l->user->name, ' ') }}</a>@endforeach
</section>
@endif
@foreach ($late as $l)
<section class="kad amaran"><x-face :u="$l->user" /><div class="isi"><strong>{{ $l->user_id === auth()->id() ? __('You') : $l->user->name }}, {{ lcfirst($l->dueText()) }}</strong><span>{{ $l->item->name }}{{ $l->location ? __(' at :location', ['location' => $l->location->name]) : '' }}</span></div>
    @if ($l->user_id === auth()->id())<a class="btn bahaya" href="{{ route('items.show', $l->item) }}#pulang">{{ __('Return') }}</a>@else<form method="post" action="{{ route('remind', $l->item) }}">@csrf<button class="btn bahaya">{{ __('Remind') }}</button></form>@endif</section>
@endforeach
@php($shown = [])
@forelse ($posts as $a)
@php($g = $a->photo ?? (in_array($a->location_id, $shown) ? null : $a->location?->photo))
@php($shown[] = $a->location_id)
<article class="kad pos" id="a{{ $a->id }}">
    <div class="baris"><x-face :u="$a->user" /><div class="isi"><span class="ayat"><strong>{{ $a->user->name }}</strong> {{ $a->says() }}</span><span>{{ bila($a->created_at) }}{{ $a->by ? __(', recorded by :by', ['by' => $a->by->name]) : '' }}</span></div><a href="{{ route('items.show', $a->item) }}" aria-label="{{ $a->item->name }}"><x-pic :i="$a->item" s="46" /></a></div>
    @if ($a->note)<p class="nota">{{ $a->note }}</p>@endif
    @if ($g)<img class="pos-img" src="{{ gambar($g) }}" alt="{{ $a->photo ? __('Photo from :user', ['user' => $a->user->name]) : $a->location->name }}" loading="lazy">@endif
    <details class="komen" @if($a->comments->isNotEmpty()) open @endif>
        <summary><span class="btn kosong-btn"><x-ico n="akt" s="20" />{{ __('Comment:x', ['x' => $a->comments->isNotEmpty() ? " ({$a->comments->count()})" : '']) }}</span></summary>
        @foreach ($a->comments as $c)<div class="baris kecil"><x-face :u="$c->user" s="32" /><div class="isi"><strong>{{ $c->user->name }}</strong><p>{{ $c->body }}</p></div></div>@endforeach
        <form method="post" action="{{ route('comment', $a) }}" class="tulis">@csrf<input name="body" required maxlength="500" aria-label="{{ __('Write a comment') }}" placeholder="{{ __('Write a comment') }}"><button class="btn utama">{{ __('Send') }}</button></form>
    </details>
    @if ($a->item->openLoan && $a->item->openLoan->user_id !== auth()->id())<form method="post" action="{{ route('wait', $a->item) }}" class="nak">@csrf<button class="btn kosong-btn {{ isset($waits[$a->item_id]) ? 'hijau' : '' }}"><x-ico :n="isset($waits[$a->item_id]) ? 'ok' : 'ambil'" s="20" />{{ isset($waits[$a->item_id]) ? __('You are next') : __('I need it next') }}</button></form>@endif
</article>
@empty
<section class="kad"><p class="tiada">{{ __('No activity yet. When someone takes or returns a tool, it shows up here.') }}</p></section>
@endforelse
{{ $posts->links('pager') }}
</div>
</x-layout>
