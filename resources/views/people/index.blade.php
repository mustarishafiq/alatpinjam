<x-layout title="{{ __('People') }}" tab="people">
@can('admin')<x-slot:actions><button type="button" class="btn utama" data-open="orang-baru"><x-ico n="tambah" s="20" />{{ __('Add') }}</button></x-slot:actions>
@endcan
<div class="orang-grid">
@foreach ($people as $p)
<a class="kad baris {{ $p->active ? '' : 'pudar' }}" href="{{ route('people.show', $p) }}"><x-face :u="$p" s="60" /><div class="isi"><strong>{{ $p->name }}@if ($p->isAdmin()) <small>Admin</small>@endif</strong><span>{{ ! $p->active ? __('Account closed') : ($p->openLoans->isEmpty() ? __('Not holding any tools') : $p->openLoans->map(fn ($l) => $l->item->name)->take(3)->implode(', ').($p->openLoans->count() > 3 ? __(' and more') : '')) }}</span>@if ($p->openLoans->contains(fn ($l) => $l->isLate()))<b class="merah">{{ __('Something is late') }}</b>@endif</div>@if ($p->openLoans->isNotEmpty())<span class="pegang" aria-hidden="true">@foreach ($p->openLoans->take(2) as $l)<x-pic :i="$l->item" s="52" />@endforeach @if ($p->openLoans->count() > 2)<b>+{{ $p->openLoans->count() - 2 }}</b>@endif</span>@endif</a>
@endforeach
</div>
@can('admin')
<x-panel id="orang-baru" title="{{ __('Add people') }}"><form method="post" action="{{ route('people.store') }}" enctype="multipart/form-data">@csrf
    <label class="medan">{{ __('Name') }}<input name="name" required maxlength="80" value="{{ old('name') }}"></label>
    <label class="medan">{{ __('Phone') }} <small>{{ __('(for WhatsApp)') }}</small><input name="phone" type="tel" maxlength="20" value="{{ old('phone') }}"></label>
    <label class="medan">{{ __('Kiosk PIN') }} <small>{{ __('(optional, 4 to 6 digits)') }}</small><input name="pin" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" autocomplete="off"></label>
    <label class="suis"><input type="checkbox" name="wa_on" value="1"><span>{{ __('WhatsApp reminders') }}<small>{{ __('Tick only if they have agreed.') }}</small></span></label>
    <x-photo-input label="{{ __('Add a face photo') }}" /><button class="btn utama besar">{{ __('Add') }}</button></form></x-panel>
@endcan
</x-layout>
