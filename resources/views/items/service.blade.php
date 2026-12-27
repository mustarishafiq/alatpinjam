@php($adm = $me->isAdmin())
@if ($adm || $item->plans->isNotEmpty() || $logs->isNotEmpty())
<section class="kad rekod" id="service-card"><h2>{{ __('Service') }}</h2>
@if ($item->meter !== null)<div class="baris"><div class="isi"><strong>{{ __('Meter :n hours', ['n' => number_format($item->meter)]) }}</strong><span>{{ __('Updated when the tool is returned') }}</span></div>@if ($adm)<button type="button" class="btn halus kecil-btn" data-open="meter">{{ __('Edit') }}</button>@endif</div>@endif
@forelse ($item->plans as $p)
<div class="baris"><div class="isi"><strong>{{ $p->name }}</strong><b class="{{ ['due' => 'merah', 'soon' => 'amber'][$p->stage($item->meter)] ?? 'hijau' }}">{{ $p->dueText($item->meter) }}</b><span>{{ $p->everyText() }}{{ $p->block ? __(', blocks loans when overdue') : '' }}</span></div>@if ($adm)<button type="button" class="btn halus kecil-btn" data-open="jadual-{{ $p->id }}" aria-label="{{ __('Edit schedule :p', ['p' => $p->name]) }}">{{ __('Edit') }}</button>@endif</div>
@empty<p class="tiada">{{ __('This tool has no service schedule yet.') }}</p>@endforelse
@if ($adm)<div class="dua">@if ($s !== 'servis')<button type="button" class="btn {{ $item->plans->isEmpty() ? 'lembut' : 'utama' }}" data-open="servis">{{ __('Record service') }}</button>@endif<button type="button" class="btn lembut" data-open="jadual">{{ __('Add schedule') }}</button></div>@endif
</section>
@if ($logs->isNotEmpty())
<section class="kad rekod"><div class="tajuk-kad"><h2>{{ __('Service records') }}</h2>@if ($adm && $spent > 0)<span class="kos">RM{{ number_format($spent, 2) }}</span>@endif</div>
@foreach ($logs as $l)<div class="baris"><div class="isi"><strong>{{ $l->work }}</strong><span>{{ tarikh($l->done_on) }}{{ $l->hours !== null ? trans_choice(', :n hour|, :n hours', number_format($l->hours), ['n' => number_format($l->hours)]) : '' }}{{ $l->vendor ? ", {$l->vendor}" : '' }}</span>@if ($adm && $l->cost !== null)<span>RM{{ number_format($l->cost, 2) }}</span>@endif @if ($l->note)<p>{{ $l->note }}</p>@endif</div>
@if ($adm && $l->photo)<a href="{{ gambar($l->photo) }}" target="_blank" rel="noopener"><img class="kecil-img" src="{{ gambar($l->photo) }}" alt="{{ __('Receipt or service photo') }}" loading="lazy"></a>@endif
@if ($adm)<form method="post" action="{{ route('service.drop', $l) }}" data-confirm="{{ __('Delete this service record?') }}">@csrf @method('delete')<button class="bulat" aria-label="{{ __('Delete record :work', ['work' => $l->work]) }}"><x-ico n="silang" s="18" /></button></form>@endif</div>@endforeach
</section>
@endif
@endif
@if ($adm)
<datalist id="jenis-servis">@foreach ([__('Change engine oil'), __('Full service'), __('Safety check'), __('Change air filter'), __('Change carbon brushes'), __('Change blade or bit'), __('Calibration')] as $n)<option>{{ $n }}</option>@endforeach</datalist>
<x-panel id="servis" title="{{ __('Record service for :item', ['item' => $item->name]) }}"><form method="post" action="{{ route('service.record', $item) }}" enctype="multipart/form-data">@csrf
    @if ($item->plans->isNotEmpty())<fieldset class="pilih peringatan"><legend>{{ __('What was done?') }}</legend>@foreach ($item->plans as $p)<label class="suis"><input type="checkbox" name="plans[]" value="{{ $p->id }}" @checked(old('done_on') ? in_array($p->id, old('plans', [])) : $p->stage($item->meter) !== null)><span>{{ $p->name }}<small>{{ $p->dueText($item->meter) }}</small></span></label>@endforeach</fieldset>@endif
    <label class="medan">{{ $item->plans->isEmpty() ? __('What was done?') : __('Other work') }} @if ($item->plans->isNotEmpty())<small>{{ __('(optional)') }}</small>@endif<input name="other" maxlength="120" value="{{ old('other') }}" list="jenis-servis" placeholder="{{ __('Example: Replaced switch') }}" @required($item->plans->isEmpty())></label>
    <div class="dua"><label class="medan">{{ __('Date') }}<input type="date" name="done_on" required max="{{ today()->toDateString() }}" value="{{ old('done_on', today()->toDateString()) }}"></label><label class="medan">{{ __('Cost') }} <small>(RM)</small><input type="number" name="cost" min="0" step="0.01" inputmode="decimal" value="{{ old('cost') }}"></label></div>
    @if ($item->meter !== null)<label class="medan">{{ __('Hour meter reading') }}<input type="number" name="hours" min="0" max="9999999" inputmode="numeric" value="{{ old('hours', $item->meter) }}"></label>@endif
    <label class="medan">{{ __('Done by') }} <small>{{ __('(optional)') }}</small><input name="vendor" maxlength="80" value="{{ old('vendor') }}" placeholder="{{ __('Person or workshop') }}"></label>
    <label class="medan">{{ __('Notes') }} <small>{{ __('(optional)') }}</small><input name="note" maxlength="500" value="{{ old('note') }}"></label>
    @if ($item->status === 'repair')<label class="suis"><input type="checkbox" name="ready" value="1" checked><span>{{ __('Repair finished') }}<small>{{ __('The tool can be borrowed again.') }}</small></span></label>@endif
    <x-photo-input label="{{ __('Receipt photo') }}" /><button class="btn utama besar">{{ __('Save service') }}</button></form></x-panel>
<x-panel id="jadual" title="{{ __('Add service schedule') }}"><form method="post" action="{{ route('plans.store', $item) }}">@csrf
    @include('items.plan-fields', ['p' => new App\Models\ServicePlan])
    @if ($same > 1)<label class="suis"><input type="checkbox" name="all" value="1" @checked(old('all'))><span>{{ __('Use for all :same :item', ['same' => $same, 'item' => $item->name]) }}</span></label>@endif
    <button class="btn utama besar">{{ __('Add schedule') }}</button></form></x-panel>
@foreach ($item->plans as $p)
<x-panel id="jadual-{{ $p->id }}" title="{{ __('Edit schedule') }}"><form method="post" action="{{ route('plans.update', $p) }}">@csrf @method('put')
    @include('items.plan-fields', ['p' => $p])<button class="btn utama besar">{{ __('Save') }}</button></form>
    <form class="buang" method="post" action="{{ route('plans.drop', $p) }}" data-confirm="{{ __('Remove schedule :p?', ['p' => $p->name]) }}">@csrf @method('delete')<button class="btn halus besar">{{ __('Remove schedule') }}</button></form></x-panel>
@endforeach
@if ($item->meter !== null)<x-panel id="meter" title="{{ __('Hour meter of :item', ['item' => $item->name]) }}"><form method="post" action="{{ route('meter', $item) }}">@csrf<label class="medan">{{ __('Current reading') }}<input type="number" name="meter" required min="0" max="9999999" inputmode="numeric" value="{{ old('meter', $item->meter) }}"></label><button class="btn utama besar">{{ __('Save') }}</button></form></x-panel>@endif
@endif
