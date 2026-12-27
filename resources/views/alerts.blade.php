<x-layout title="Peringatan" tab="account" :back="route('account')">
<div class="sempit">
<div class="saluran">
@foreach ($ways as [$ch, $name, $ico, $on, $people, $ok, $bad, $mine])
<section class="kad"><div class="baris"><i class="bulat hijau"><x-ico :n="$ico" /></i><div class="isi"><strong>{{ $name }}</strong><span>{{ $on ? 'Dah disambung. Angka bulan ini.' : 'Belum disambung' }}</span></div></div>
@if ($on)<div class="angka"><div><strong>{{ $people }}/{{ $total }}</strong>orang terima</div><div><strong>{{ $ok }}</strong>dihantar</div><div><strong class="{{ $bad ? 'merah' : '' }}">{{ $bad }}</strong>gagal</div></div>
@if ($mine)<form method="post" action="{{ route('alerts.test') }}">@csrf<input type="hidden" name="channel" value="{{ $ch }}"><button class="btn lembut">Hantar ujian kepada aku</button></form>
@else<a class="btn lembut besar" href="{{ route('account') }}">Hidupkan untuk aku</a>@endif
@else<p class="petua">{{ $ch === 'wa' ? 'Perlu akaun WhatsApp Business dari Meta.' : 'Perlu tetapan server e-mel.' }} Orang yang urus server boleh ikut langkah dalam README.</p>@endif
</section>
@endforeach
</div>
<section class="kad"><h2>Bila dihantar</h2><p class="petua">Jam 8 pagi: sehari sebelum pulang, pada hari pulang, kemudian selepas 1, 3 dan 7 hari lewat, dan setiap minggu. Semua alat seorang masuk dalam satu mesej. Admin dapat ringkasan alat yang lewat dan servis yang dah dekat atau sampai masa.</p><p class="petua">Terus dihantar: bila kau tekan Ingatkan, dan bila alat yang ditunggu atau ditempah dah sedia.</p></section>
<section class="kad"><h2>Mesej terkini</h2><div class="senarai">
@forelse ($list as $m)<div class="baris"><x-face :u="$m->user" /><div class="isi"><strong>{{ $m->user->name }}</strong><span>{{ App\Models\Outbox::KINDS[$m->kind] }}, {{ $m->channel === 'wa' ? 'WhatsApp' : 'e-mel' }}, {{ bila($m->created_at) }}</span>@if ($m->error)<span class="merah">{{ $m->error }}</span>@endif</div><span class="chip s-{{ $m->status }}">{{ App\Models\Outbox::STATES[$m->status] }}</span></div>
@empty<div class="belum"><i><x-ico n="mel" s="34" /></i><h2>Belum ada mesej</h2><p>Setiap WhatsApp dan e-mel yang dihantar akan disenaraikan di sini.</p></div>@endforelse
</div>{{ $list->links('pager') }}</section>
</div>
</x-layout>
