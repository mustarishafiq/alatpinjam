<x-layout title="{{ __('Import from Excel') }}" tab="items-form" :back="route('items')">
<div class="sempit">
<form method="post" action="{{ route('import') }}" enctype="multipart/form-data" class="kad borang">@csrf
    <label class="fail"><input type="file" name="file" required accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" data-fail><i><x-ico n="muat" s="28" /></i><strong>{{ __('Choose an Excel or CSV file') }}</strong><small>{{ __('Up to 5 MB and :n units', ['n' => number_format(App\Support\ItemImport::MAX_UNITS)]) }}</small></label>
    <button class="btn utama besar">{{ __('Check file') }}</button>
    <p class="petua">{{ __('Nothing is saved yet. You can check the list first.') }}</p>
</form>
<section class="kad"><div class="tajuk-kad"><h2>{{ __('Columns in the file') }}</h2><a class="btn lembut" href="{{ route('import.template') }}"><x-ico n="ambil" s="20" />{{ __('Template') }}</a></div>
    <p class="petua">{{ __('Only') }} <strong>{{ __('Tool name') }}</strong> {{ __('is required. Column order does not matter, and Malay headings such as Nama alat, Bilangan and Lokasi work too.') }}</p>
    <dl class="lajur-senarai">
        @foreach ([__('Tool name') => __('Required'), __('Code') => __('Leave empty and one is made for you'), __('Quantity') => __('Empty means 1 unit'), __('Storage place') => __('New places are created for you'), __('Shelf') => __('Example: Shelf B2'), __('Serial no.') => __('One row per unit'), __('Barcode') => __('Factory barcode that can be scanned'), __('Unit price') => __('Only admins see this'), __('Notes') => __('Any remarks')] as $k => $n)<div><dt>{{ $k }}</dt><dd>{{ $n }}</dd></div>@endforeach
    </dl>
</section>
</div>
</x-layout>
