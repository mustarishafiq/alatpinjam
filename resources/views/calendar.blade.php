<x-layout title="{{ __('Book tools') }}" tab="calendar">
<x-slot:actions>
    <div class="minggu">
        @if ($from->gt(today()))<a class="bulat" href="{{ route('calendar', ['from' => $from->copy()->subWeek()->max(today())->toDateString(), 'search' => request('search')]) }}" aria-label="{{ __('Previous week') }}"><x-ico n="kembali" /></a>@endif
        <a class="bulat pusing" href="{{ route('calendar', ['from' => $from->copy()->addWeek()->toDateString(), 'search' => request('search')]) }}" aria-label="{{ __('Next week') }}"><x-ico n="kembali" /></a>
    </div>
</x-slot:actions>
<section class="kad rapat">
    @if ($kits->isNotEmpty() && ! request('search'))<nav class="tapis geser tempah-set" aria-label="{{ __('Book a kit') }}"><strong>{{ __('Book a kit') }}</strong>@foreach ($kits as $k)<a href="{{ route('kits.show', $k) }}#book"><x-ico n="set" s="20" />{{ $k->name }}</a>@endforeach</nav>@endif
    <form class="cari garis"><x-ico n="cari" s="20" /><input name="search" value="{{ request('search') }}" aria-label="{{ __('Find a tool to book') }}" placeholder="{{ __('Find a tool to book') }}"><input type="hidden" name="from" value="{{ $from->toDateString() }}"></form>
    @if ($week['rows'])<p class="petua">{{ __('Press a + space to book') }}</p><x-week :week="$week" :book="true" />{{ $week['items']->links('pager') }}
    @else<p class="tiada">{{ __('No tools found.') }}</p>@endif
</section>
<x-panel id="p-tempah" title="{{ __('Book') }}">
    <form method="post" data-bookform>@csrf
        <div class="dua"><label class="medan">{{ __('From') }}<input type="date" name="from" required min="{{ today()->toDateString() }}"></label><label class="medan">{{ __('To') }}<input type="date" name="to" required min="{{ today()->toDateString() }}"></label></div>
        <x-who :people="$people" /><x-place-select :places="$places" />
        <button class="btn utama besar">{{ __('Book') }}</button>
    </form>
</x-panel>
<x-panel id="p-batal" title="{{ __('Cancel this booking?') }}">
    <p data-bataltext></p>
    <form method="post" data-unbookform>@csrf @method('delete')<button class="btn bahaya besar" name="all" value="1" data-batalset hidden>{{ __('Cancel the whole kit') }}</button><button class="btn bahaya besar" data-batalsatu data-satu="{{ __('Cancel booking') }}" data-set="{{ __('Cancel this tool only') }}">{{ __('Cancel booking') }}</button></form>
</x-panel>
</x-layout>
