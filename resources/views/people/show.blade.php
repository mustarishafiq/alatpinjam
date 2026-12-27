@php($me = auth()->user())
<x-layout title="{{ $person->is($me) ? __('Tools with you') : $person->name }}" tab="people-show" :back="$person->is($me) ? route('home') : route('people')">
<div class="sempit">
<section class="kad"><div class="baris"><x-face :u="$person" s="72" /><div class="isi"><strong class="nama">{{ $person->name }}</strong><span>{{ $person->openLoans->isEmpty() ? __('Not holding any tools') : trans_choice('Holding :n tool|Holding :n tools', $person->openLoans->count(), ['n' => $person->openLoans->count()]) }}</span></div></div>
    @if ($person->phone && ! $person->is($me))<div class="dua"><a class="btn lembut" href="tel:{{ preg_replace('/[^0-9+]/', '', $person->phone) }}"><x-ico n="tel" s="20" />{{ __('Phone') }}</a><a class="btn lembut" target="_blank" rel="noopener" href="https://wa.me/{{ $person->waNumber() }}"><x-ico n="wa" s="20" />WhatsApp</a></div>@endif
</section>
@if ($person->openLoans->isNotEmpty())<section class="kad"><h2>{{ __('Holding now') }}</h2>@foreach ($person->openLoans as $l)<div class="baris"><a href="{{ route('items.show', $l->item) }}" aria-label="{{ $l->item->name }}"><x-pic :i="$l->item" s="56" /></a><div class="isi"><strong>{{ $l->item->name }} <small>{{ $l->item->code }}</small></strong><span>{{ $l->location?->name ?? __('No location recorded') }}</span><b class="{{ $l->isLate() ? 'merah' : 'hijau' }}">{{ $l->dueText() }}</b></div><a class="btn {{ $person->is($me) ? 'utama' : 'lembut' }}" href="{{ route('items.show', $l->item) }}{{ $person->is($me) ? '#return' : '' }}">{{ $person->is($me) ? __('Return') : __('View') }}</a></div>@endforeach</section>@endif
@can('admin')
<section class="kad"><h2>{{ __('Account') }}</h2>
    @if ($link = session('invite'))<div class="jemput"><p>{{ __('Send this link to :person. It works once, within 7 days.', ['person' => $person->name]) }}</p><input readonly value="{{ $link }}" aria-label="{{ __('Invitation link') }}"><div class="dua"><button type="button" class="btn utama" data-copy="{{ $link }}">{{ __('Copy') }}</button>@if ($person->phone)<a class="btn lembut" target="_blank" rel="noopener" href="https://wa.me/{{ $person->waNumber() }}?text={{ rawurlencode(__('Hi :person, here is your link to join :config: :link', ['person' => $person->name, 'config' => config('app.name'), 'link' => $link])) }}"><x-ico n="wa" s="20" />WhatsApp</a>@endif</div></div>
    @elseif ($person->active)<div class="baris"><div class="isi"><strong>{{ $person->password ? __('Has app access') : __('Kiosk only') }}</strong><span>{{ $person->email ?? __('No e-mail yet') }}</span></div><form method="post" action="{{ route('people.invite', $person) }}">@csrf<button class="btn lembut">{{ $person->password ? __('Reset access') : __('Invite') }}</button></form></div>@endif
    <form method="post" action="{{ route('people.update', $person) }}" enctype="multipart/form-data" class="borang">@csrf @method('put')
        <label class="medan">{{ __('Name') }}<input name="name" required maxlength="80" value="{{ old('name', $person->name) }}"></label>
        <div class="dua"><label class="medan">{{ __('Phone') }}<input name="phone" type="tel" maxlength="20" value="{{ old('phone', $person->phone) }}"></label><label class="medan">{{ __('Role') }}<select name="role"><option value="staff" @selected($person->role === 'staff')>{{ __('Member') }}</option><option value="admin" @selected($person->role === 'admin')>Admin</option></select></label></div>
        <label class="medan">{{ __('Kiosk PIN') }} <small>{{ $person->pin ? __('(already set, fill in to change)') : __('(optional)') }}</small><input name="pin" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" autocomplete="off"></label>
        @if ($person->pin)<label class="suis"><input type="checkbox" name="drop_pin" value="1"><span>{{ __('Remove PIN') }}</span></label>@endif
        <x-photo-input label="{{ __('Change photo') }}" />
        <input type="hidden" name="alerts" value="1">
        @if ($person->wa_stopped_at && ! $person->is($me))<p class="petua">{{ __(':person has stopped WhatsApp messages. Only they can turn them back on, in Account or by replying START.', ['person' => $person->name]) }}</p>
        @else<label class="suis"><input type="checkbox" name="wa_on" value="1" @checked($person->wa_on)><span>{{ __('WhatsApp reminders') }}<small>{{ __('Tick only if they have agreed.') }}</small></span></label>@endif
        @if ($person->is($me))<label class="suis"><input type="checkbox" name="mail_on" value="1" @checked($person->mail_on)><span>{{ __('E-mail reminders') }}</span></label>@endif
        <label class="suis"><input type="checkbox" name="active" value="1" @checked($person->active)><span>{{ __('Account active') }}<small>{{ __('Turn off when this person has left.') }}</small></span></label>
        <button class="btn utama besar">{{ __('Save') }}</button></form>
</section>
@endcan
<section class="kad"><h2>{{ __('History') }}</h2>@forelse ($history as $a)<div class="baris"><x-pic :i="$a->item" s="42" /><div class="isi"><strong>{{ ucfirst($a->says()) }}</strong><span>{{ bila($a->created_at) }}</span></div></div>@empty<p class="tiada">{{ __('No history yet.') }}</p>@endforelse</section>
</div>
</x-layout>
