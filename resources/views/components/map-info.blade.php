@props(['map', 'open' => true])
@php($all = $map['pins']->concat($map['lost'])->sortBy(fn ($p) => $p['loan']->due_on))
@forelse ($all as $p)
<article class="info" data-info="{{ $p['id'] }}" @unless($open && $loop->first) hidden @endunless>
    <a class="info-atas" href="{{ route('items.show', $p['id']) }}"><x-pic :i="$p['item']" s="76" /><span><strong>{{ __(':name with :user', ['name' => $p['item']->name, 'user' => $p['loan']->user_id === auth()->id() ? __('you') : $p['loan']->user->name]) }}</strong><span>{{ $p['item']->place() }}</span><b class="{{ $p['loan']->isLate() ? 'merah' : 'hijau' }}">{{ $p['loan']->dueText() }}</b></span></a>
    <div class="dua">
        @if ($p['loan']->user->phone && $p['loan']->user_id !== auth()->id())<a class="btn lembut" href="tel:{{ preg_replace('/[^0-9+]/', '', $p['loan']->user->phone) }}"><x-ico n="tel" s="20" />{{ __('Phone') }}</a>@else<a class="btn lembut" href="{{ route('items.show', $p['id']) }}">{{ __('Details') }}</a>@endif
        @if ($p['loan']->isLate() && $p['loan']->user_id !== auth()->id())<form method="post" action="{{ route('remind', $p['id']) }}">@csrf<button class="btn utama"><x-ico n="loceng" s="20" />{{ __('Remind') }}</button></form>
        @elseif ($p['at'])<a class="btn utama" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ $p['at'][0] }},{{ $p['at'][1] }}"><x-ico n="arah" s="20" />{{ __('Directions') }}</a>
        @else<a class="btn utama" href="{{ route('items.show', $p['id']) }}#location"><x-ico n="peta" s="20" />{{ __('Set location') }}</a>@endif
    </div>
</article>
@empty
<p class="tiada">{{ __('No tools are on loan.') }}</p>
@endforelse
