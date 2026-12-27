@php($g = fn ($k) => $groups->get($k) ?? collect())
@php($move = $g('extra')->filter(fn ($r) => ! $r->item->openLoan && $r->item->status !== 'retired'))
<x-layout title="{{ __('Finish audit') }}" tab="audit-kira" :back="route('audit.show', $audit)">
<form method="post" action="{{ route('audit.close', $audit) }}" class="sempit">@csrf
<section class="kad angka tiga"><div><strong>{{ $g('found')->count() }}</strong>dijumpai</div><div><strong class="{{ $g('missing')->count() ? 'merah' : '' }}">{{ $g('missing')->count() }}</strong>{{ __('not found') }}</div><div><strong>{{ $g('extra')->count() }}</strong>{{ __('wrong place') }}</div></section>
@if ($g('missing')->isNotEmpty())<section class="kad"><h2>{{ __('Mark as lost') }}</h2><p class="petua">{{ __('Marked tools cannot be borrowed until they are found. Untick any you know are somewhere else.') }}</p><div class="senarai">
@foreach ($g('missing') as $r)<label class="baris pilih-baris"><input type="checkbox" name="lost[]" value="{{ $r->item_id }}" checked><x-pic :i="$r->item" s="48" /><span class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong><span>{{ $r->item->shelf ?: __('No shelf') }}</span></span></label>@endforeach</div></section>@endif
@if ($g('extra')->isNotEmpty())<section class="kad"><h2>{{ __('Wrong place') }}</h2><div class="senarai">@foreach ($g('extra') as $r)<div class="baris"><x-pic :i="$r->item" s="48" /><div class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong><b class="amber">{{ $r->was }}</b></div></div>@endforeach</div>
@if ($move->isNotEmpty())<label class="suis"><input type="checkbox" name="fix" value="1" checked><span>{{ trans_choice('Move :n tool to :place|Move :n tools to :place', $move->count(), ['n' => $move->count(), 'place' => $audit->place]) }}</span></label>@endif
@if ($g('extra')->contains(fn ($r) => $r->item->openLoan))<p class="petua">{{ __('Tools that are still on loan are not changed. Open the tool and record the return if it is really back.') }}</p>@endif</section>@endif
@foreach (['out' => __('Still on loan'), 'moved' => __('Moved during the audit')] as $k => $t)@if ($g($k)->isNotEmpty())<section class="kad"><h2>{{ $t }}</h2><p class="petua">{{ __('Not counted as missing.') }}</p><div class="senarai">@foreach ($g($k) as $r)<div class="baris"><x-pic :i="$r->item" s="48" /><div class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong><span>{{ $r->was }}</span></div></div>@endforeach</div></section>@endif @endforeach
<section class="kad lekat sebaris"><div class="dua"><button class="btn utama besar">{{ __('Finish audit') }}</button><a class="btn halus besar" href="{{ route('audit.show', $audit) }}">{{ __('Keep counting') }}</a></div></section>
</form>
</x-layout>
