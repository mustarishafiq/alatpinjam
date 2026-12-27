<x-layout title="{{ __('Reminders') }}" tab="account" :back="route('account')">
<div class="sempit">
<div class="saluran">
@foreach ($ways as [$ch, $name, $ico, $on, $people, $ok, $bad, $mine])
<section class="kad"><div class="baris"><i class="bulat hijau"><x-ico :n="$ico" /></i><div class="isi"><strong>{{ $name }}</strong><span>{{ $on ? __('Connected. Figures for this month.') : __('Not connected') }}</span></div></div>
@if ($on)<div class="angka"><div><strong>{{ $people }}/{{ $total }}</strong>{{ __('people receive this') }}</div><div><strong>{{ $ok }}</strong>{{ __('sent') }}</div><div><strong class="{{ $bad ? 'merah' : '' }}">{{ $bad }}</strong>{{ __('failed') }}</div></div>
@if ($mine)<form method="post" action="{{ route('alerts.test') }}">@csrf<input type="hidden" name="channel" value="{{ $ch }}"><button class="btn lembut">{{ __('Send me a test') }}</button></form>
@else<a class="btn lembut besar" href="{{ route('account') }}">{{ __('Turn on for me') }}</a>@endif
@else<p class="petua">{{ __(':x Whoever runs the server can follow the steps in the README.', ['x' => $ch === 'wa' ? __('Needs a WhatsApp Business account from Meta.') : __('Needs an e-mail server.')]) }}</p>@endif
</section>
@endforeach
</div>
<section class="kad"><h2>{{ __('When they are sent') }}</h2><p class="petua">{{ __('At 8 am: the day before a tool is due, on the due date, then 1, 3 and 7 days late, and weekly after that. Everything one person holds goes in one message. Admins get a summary of late tools and of service that is due or coming up.') }}</p><p class="petua">{{ __('Right away: when you press Remind, and when a tool someone is waiting for or has booked is ready.') }}</p></section>
<section class="kad"><h2>{{ __('Recent messages') }}</h2><div class="senarai">
@forelse ($list as $m)<div class="baris"><x-face :u="$m->user" /><div class="isi"><strong>{{ $m->user->name }}</strong><span>{{ __(App\Models\Outbox::KINDS[$m->kind]) }}, {{ $m->channel === 'wa' ? 'WhatsApp' : __('e-mail') }}, {{ bila($m->created_at) }}</span>@if ($m->error)<span class="merah">{{ $m->reason() }}</span>@endif</div><span class="chip s-{{ $m->status }}">{{ __(App\Models\Outbox::STATES[$m->status]) }}</span></div>
@empty<div class="belum"><i><x-ico n="mel" s="34" /></i><h2>{{ __('No messages yet') }}</h2><p>{{ __('Every WhatsApp and e-mail sent will be listed here.') }}</p></div>@endforelse
</div>{{ $list->links('pager') }}</section>
</div>
</x-layout>
