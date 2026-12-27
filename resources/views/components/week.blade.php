@props(['week', 'book' => false])
<div class="kal">
    <div class="kal-baris kal-kepala"><span></span>
        @foreach ($week['days'] as $d)<span @class(['hari', 'ini' => $d->isToday()])>{{ mb_substr($d->translatedFormat('l'), 0, 3) }}<strong>{{ $d->day }}</strong></span>@endforeach
    </div>
    @foreach ($week['rows'] as $row)
    <div class="kal-baris">
        <a class="kal-alat" href="{{ route('items.show', $row['item']) }}" title="{{ $row['item']->code }}"><x-pic :i="$row['item']" s="34" /><span>{{ $row['item']->name }}</span><small>{{ $row['item']->code }}</small></a>
        @foreach ($row['bars'] as $b)
        @php($mine = $b['id'] && $book && ($b['user']->id === auth()->id() || auth()->user()->isAdmin()))
        <{{ $mine ? 'button type=button' : 'span' }} @class(['bar', 'b-'.$b['kind'], 'h'.(($b['user']?->id ?? 0) % 6) => in_array($b['kind'], ['guna', 'tempah'])]) style="grid-column: {{ $b['start'] + 2 }} / span {{ $b['len'] }}" title="{{ $b['user']?->name }}{{ $b['kind'] === 'tempah' ? __(' (booking)') : '' }}{{ $b['kit'] ? ', '.$b['kit'] : '' }}"
            @if ($mine) data-unbook="{{ route('unbook', $b['id']) }}" data-text="{{ $row['item']->name }}, {{ $b['user']->name }}" data-kit="{{ $b['kit'] }}" aria-label="{{ __('Booking of :name by :name2', ['name' => $row['item']->name, 'name2' => $b['user']->name]) }}" @endif>
            @if ($b['user'])<x-face :u="$b['user']" s="28" />@else<x-ico n="rosak" s="24" />@endif
            <b>{{ $b['kind'] === 'lewat' ? __('Late, not returned') : ($b['kind'] === 'baiki' ? __('In repair') : ($b['user']->id === auth()->id() ? __('You') : $b['user']->name)) }}</b>
        </{{ $mine ? 'button' : 'span' }}>
        @endforeach
        @if ($book)
        @foreach ($row['gaps'] as $g)
        <button type="button" class="kosong" style="grid-column: {{ $g['start'] + 2 }} / span {{ $g['len'] }}" data-book="{{ route('book', $row['item']) }}" data-name="{{ $row['item']->name }}" data-code="{{ $row['item']->code }}" data-from="{{ $g['from']->toDateString() }}" data-to="{{ $g['from']->copy()->addDays(min(1, $g['len'] - 1))->toDateString() }}" aria-label="{{ __('Book :name :code from :date', ['name' => $row['item']->name, 'code' => $row['item']->code, 'date' => tarikh($g['from'], true)]) }}">+</button>
        @endforeach
        @endif
    </div>
    @endforeach
</div>
