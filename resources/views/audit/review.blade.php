@php($g = fn ($k) => $groups->get($k) ?? collect())
@php($move = $g('extra')->filter(fn ($r) => ! $r->item->openLoan && $r->item->status !== 'retired'))
<x-layout title="Tamatkan audit" tab="audit-kira" :back="route('audit.show', $audit)">
<form method="post" action="{{ route('audit.close', $audit) }}" class="sempit">@csrf
<section class="kad angka tiga"><div><strong>{{ $g('found')->count() }}</strong>dijumpai</div><div><strong class="{{ $g('missing')->count() ? 'merah' : '' }}">{{ $g('missing')->count() }}</strong>tak dijumpai</div><div><strong>{{ $g('extra')->count() }}</strong>salah tempat</div></section>
@if ($g('missing')->isNotEmpty())<section class="kad"><h2>Tanda sebagai hilang</h2><p class="petua">Alat yang ditanda tak boleh dipinjam sampai dijumpai. Buang tanda kalau kau tahu alat tu ada di tempat lain.</p><div class="senarai">
@foreach ($g('missing') as $r)<label class="baris pilih-baris"><input type="checkbox" name="lost[]" value="{{ $r->item_id }}" checked><x-pic :i="$r->item" s="48" /><span class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong><span>{{ $r->item->shelf ?: 'Tiada rak' }}</span></span></label>@endforeach</div></section>@endif
@if ($g('extra')->isNotEmpty())<section class="kad"><h2>Salah tempat</h2><div class="senarai">@foreach ($g('extra') as $r)<div class="baris"><x-pic :i="$r->item" s="48" /><div class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong><b class="amber">{{ $r->was }}</b></div></div>@endforeach</div>
@if ($move->isNotEmpty())<label class="suis"><input type="checkbox" name="fix" value="1" checked><span>Tukar lokasi {{ $move->count() }} alat ke {{ $audit->place }}</span></label>@endif
@if ($g('extra')->contains(fn ($r) => $r->item->openLoan))<p class="petua">Alat yang masih dipinjam tak diubah. Buka alat tu dan rekod dipulangkan kalau memang dah pulang.</p>@endif</section>@endif
@foreach (['out' => 'Masih dipinjam', 'moved' => 'Bergerak semasa audit'] as $k => $t)@if ($g($k)->isNotEmpty())<section class="kad"><h2>{{ $t }}</h2><p class="petua">Tak dikira sebagai hilang.</p><div class="senarai">@foreach ($g($k) as $r)<div class="baris"><x-pic :i="$r->item" s="48" /><div class="isi"><strong>{{ $r->item->name }} <small>{{ $r->item->code }}</small></strong><span>{{ $r->was }}</span></div></div>@endforeach</div></section>@endif @endforeach
<section class="kad lekat sebaris"><div class="dua"><button class="btn utama besar">Tamatkan audit</button><a class="btn halus besar" href="{{ route('audit.show', $audit) }}">Kira lagi</a></div></section>
</form>
</x-layout>
