Hai {!! $person->name !!}. {!! $d['intro'] !!}

@foreach (array_slice($d['rows'], 0, 20) as [$t, $s])
- {!! $t !!}: {!! $s !!}
@endforeach

{!! $d['button'] !!}: {!! $d['url'] !!}

{!! config('app.name') !!}, untuk {!! $person->team->name !!}
Berhenti terima e-mel ni: {!! $stop !!}
