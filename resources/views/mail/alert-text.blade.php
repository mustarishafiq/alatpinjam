{!! __('Hi :person. :d', ['person' => $person->name, 'd' => $d['intro']]) !!}

@foreach (array_slice($d['rows'], 0, 20) as [$t, $s])
- {!! $t !!}: {!! $s !!}
@endforeach

{!! $d['button'] !!}: {!! $d['url'] !!}

{!! __('Sent for :team.', ['team' => $person->team->name]) !!}
{!! __('Stop these e-mails:') !!} {!! $stop !!}
