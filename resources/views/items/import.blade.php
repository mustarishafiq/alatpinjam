<x-layout title="Import dari Excel" tab="items-form" :back="route('items')">
<div class="sempit">
<form method="post" action="{{ route('import') }}" enctype="multipart/form-data" class="kad borang">@csrf
    <label class="fail"><input type="file" name="file" required accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" data-fail><i><x-ico n="muat" s="28" /></i><strong>Pilih fail Excel atau CSV</strong><small>Sehingga 5 MB dan {{ number_format(App\Support\ItemImport::MAX_UNITS) }} unit</small></label>
    <button class="btn utama besar">Semak fail</button>
    <p class="petua">Belum ada apa-apa disimpan. Kau boleh semak senarainya dulu.</p>
</form>
<section class="kad"><div class="tajuk-kad"><h2>Lajur dalam fail</h2><a class="btn lembut" href="{{ route('import.template') }}"><x-ico n="ambil" s="20" />Templat</a></div>
    <p class="petua">Hanya <strong>Nama alat</strong> yang wajib. Susunan lajur tak penting, dan tajuk English macam Item, Qty dan Location pun boleh.</p>
    <dl class="lajur-senarai">
        @foreach (['Nama alat' => 'Wajib', 'Kod' => 'Kosongkan, sistem buat sendiri', 'Bilangan' => 'Kosong bermaksud 1 unit', 'Tempat simpan' => 'Tempat baru dibuat sendiri', 'Rak' => 'Contoh: Rak B2', 'No. siri' => 'Satu baris untuk satu unit', 'Barkod' => 'Barkod kilang yang boleh discan', 'Harga seunit' => 'Hanya admin nampak', 'Nota' => 'Apa-apa catatan'] as $k => $n)<div><dt>{{ $k }}</dt><dd>{{ $n }}</dd></div>@endforeach
    </dl>
</section>
</div>
</x-layout>
