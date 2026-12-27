<x-layout title="Tempah alat" tab="calendar">
<x-slot:actions>
    <div class="minggu">
        @if ($from->gt(today()))<a class="bulat" href="{{ route('calendar', ['dari' => $from->copy()->subWeek()->max(today())->toDateString(), 'cari' => request('cari')]) }}" aria-label="Minggu sebelum"><x-ico n="kembali" /></a>@endif
        <a class="bulat pusing" href="{{ route('calendar', ['dari' => $from->copy()->addWeek()->toDateString(), 'cari' => request('cari')]) }}" aria-label="Minggu seterusnya"><x-ico n="kembali" /></a>
    </div>
</x-slot:actions>
<section class="kad rapat">
    <form class="cari garis"><x-ico n="cari" s="20" /><input name="cari" value="{{ request('cari') }}" aria-label="Cari alat untuk ditempah" placeholder="Cari alat untuk ditempah"><input type="hidden" name="dari" value="{{ $from->toDateString() }}"></form>
    @if ($week['rows'])<p class="petua">Tekan ruang + untuk tempah</p><x-week :week="$week" :book="true" />{{ $week['items']->links('pager') }}
    @else<p class="tiada">Tak jumpa alat.</p>@endif
</section>
<x-panel id="p-tempah" title="Tempah">
    <form method="post" data-bookform>@csrf
        <div class="dua"><label class="medan">Dari<input type="date" name="from" required min="{{ today()->toDateString() }}"></label><label class="medan">Hingga<input type="date" name="to" required min="{{ today()->toDateString() }}"></label></div>
        <x-who :people="$people" /><x-place-select :places="$places" />
        <button class="btn utama besar">Tempah</button>
    </form>
</x-panel>
<x-panel id="p-batal" title="Batalkan tempahan?">
    <p data-bataltext></p>
    <form method="post" data-unbookform>@csrf @method('delete')<button class="btn bahaya besar">Batalkan tempahan</button></form>
</x-panel>
</x-layout>
