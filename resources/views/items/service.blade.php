@php($adm = $me->isAdmin())
@if ($adm || $item->plans->isNotEmpty() || $logs->isNotEmpty())
<section class="kad rekod" id="kad-servis"><h2>Servis</h2>
@if ($item->meter !== null)<div class="baris"><div class="isi"><strong>Meter {{ number_format($item->meter) }} jam</strong><span>Dikemas kini bila alat dipulangkan</span></div>@if ($adm)<button type="button" class="btn halus kecil-btn" data-open="meter">Ubah</button>@endif</div>@endif
@forelse ($item->plans as $p)
<div class="baris"><div class="isi"><strong>{{ $p->name }}</strong><b class="{{ ['due' => 'merah', 'soon' => 'amber'][$p->stage($item->meter)] ?? 'hijau' }}">{{ $p->dueText($item->meter) }}</b><span>{{ $p->everyText() }}{{ $p->block ? ', tahan pinjaman kalau lewat' : '' }}</span></div>@if ($adm)<button type="button" class="btn halus kecil-btn" data-open="jadual-{{ $p->id }}" aria-label="Ubah jadual {{ $p->name }}">Ubah</button>@endif</div>
@empty<p class="tiada">Belum ada jadual servis untuk alat ni.</p>@endforelse
@if ($adm)<div class="dua">@if ($s !== 'servis')<button type="button" class="btn {{ $item->plans->isEmpty() ? 'lembut' : 'utama' }}" data-open="servis">Rekod servis</button>@endif<button type="button" class="btn lembut" data-open="jadual">Tambah jadual</button></div>@endif
</section>
@if ($logs->isNotEmpty())
<section class="kad rekod"><div class="tajuk-kad"><h2>Rekod servis</h2>@if ($adm && $spent > 0)<span class="kos">RM{{ number_format($spent, 2) }}</span>@endif</div>
@foreach ($logs as $l)<div class="baris"><div class="isi"><strong>{{ $l->work }}</strong><span>{{ tarikh($l->done_on) }}{{ $l->hours !== null ? ', '.number_format($l->hours).' jam' : '' }}{{ $l->vendor ? ", {$l->vendor}" : '' }}</span>@if ($adm && $l->cost !== null)<span>RM{{ number_format($l->cost, 2) }}</span>@endif @if ($l->note)<p>{{ $l->note }}</p>@endif</div>
@if ($adm && $l->photo)<a href="{{ gambar($l->photo) }}" target="_blank" rel="noopener"><img class="kecil-img" src="{{ gambar($l->photo) }}" alt="Resit atau gambar servis" loading="lazy"></a>@endif
@if ($adm)<form method="post" action="{{ route('service.drop', $l) }}" data-confirm="Padam rekod servis ni?">@csrf @method('delete')<button class="bulat" aria-label="Padam rekod {{ $l->work }}"><x-ico n="silang" s="18" /></button></form>@endif</div>@endforeach
</section>
@endif
@endif
@if ($adm)
<datalist id="jenis-servis">@foreach (['Tukar minyak enjin', 'Servis penuh', 'Periksa keselamatan', 'Tukar penapis udara', 'Tukar berus karbon', 'Tukar mata', 'Kalibrasi'] as $n)<option>{{ $n }}</option>@endforeach</datalist>
<x-panel id="servis" title="Rekod servis {{ $item->name }}"><form method="post" action="{{ route('service.record', $item) }}" enctype="multipart/form-data">@csrf
    @if ($item->plans->isNotEmpty())<fieldset class="pilih peringatan"><legend>Apa yang dibuat?</legend>@foreach ($item->plans as $p)<label class="suis"><input type="checkbox" name="plans[]" value="{{ $p->id }}" @checked(old('done_on') ? in_array($p->id, old('plans', [])) : $p->stage($item->meter) !== null)><span>{{ $p->name }}<small>{{ $p->dueText($item->meter) }}</small></span></label>@endforeach</fieldset>@endif
    <label class="medan">{{ $item->plans->isEmpty() ? 'Apa yang dibuat?' : 'Kerja lain' }} @if ($item->plans->isNotEmpty())<small>(tak wajib)</small>@endif<input name="other" maxlength="120" value="{{ old('other') }}" list="jenis-servis" placeholder="Contoh: Tukar suis" @required($item->plans->isEmpty())></label>
    <div class="dua"><label class="medan">Tarikh<input type="date" name="done_on" required max="{{ today()->toDateString() }}" value="{{ old('done_on', today()->toDateString()) }}"></label><label class="medan">Kos <small>(RM)</small><input type="number" name="cost" min="0" step="0.01" inputmode="decimal" value="{{ old('cost') }}"></label></div>
    @if ($item->meter !== null)<label class="medan">Bacaan meter jam<input type="number" name="hours" min="0" max="9999999" inputmode="numeric" value="{{ old('hours', $item->meter) }}"></label>@endif
    <label class="medan">Dibuat oleh <small>(tak wajib)</small><input name="vendor" maxlength="80" value="{{ old('vendor') }}" placeholder="Nama orang atau bengkel"></label>
    <label class="medan">Nota <small>(tak wajib)</small><input name="note" maxlength="500" value="{{ old('note') }}"></label>
    @if ($item->status === 'repair')<label class="suis"><input type="checkbox" name="ready" value="1" checked><span>Dah siap dibaiki<small>Alat boleh dipinjam semula.</small></span></label>@endif
    <x-photo-input label="Gambar resit" /><button class="btn utama besar">Simpan servis</button></form></x-panel>
<x-panel id="jadual" title="Tambah jadual servis"><form method="post" action="{{ route('plans.store', $item) }}">@csrf
    @include('items.plan-fields', ['p' => new App\Models\ServicePlan])
    @if ($same > 1)<label class="suis"><input type="checkbox" name="all" value="1" @checked(old('all'))><span>Guna untuk semua {{ $same }} {{ $item->name }}</span></label>@endif
    <button class="btn utama besar">Tambah jadual</button></form></x-panel>
@foreach ($item->plans as $p)
<x-panel id="jadual-{{ $p->id }}" title="Ubah jadual"><form method="post" action="{{ route('plans.update', $p) }}">@csrf @method('put')
    @include('items.plan-fields', ['p' => $p])<button class="btn utama besar">Simpan</button></form>
    <form class="buang" method="post" action="{{ route('plans.drop', $p) }}" data-confirm="Buang jadual {{ $p->name }}?">@csrf @method('delete')<button class="btn halus besar">Buang jadual</button></form></x-panel>
@endforeach
@if ($item->meter !== null)<x-panel id="meter" title="Meter jam {{ $item->name }}"><form method="post" action="{{ route('meter', $item) }}">@csrf<label class="medan">Bacaan sekarang<input type="number" name="meter" required min="0" max="9999999" inputmode="numeric" value="{{ old('meter', $item->meter) }}"></label><button class="btn utama besar">Simpan</button></form></x-panel>@endif
@endif
