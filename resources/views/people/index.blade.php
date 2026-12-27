<x-layout title="{{ __('People') }}" tab="people">
@can('admin')<x-slot:actions><button type="button" class="btn utama" data-open="orang-baru"><x-ico n="tambah" s="20" />{{ __('Add') }}</button></x-slot:actions>
@endcan
<x-slot:under><p class="tajuk-kecil">{{ trans_choice(':n person|:n people', $people->count(), ['n' => $people->count()]) }}, {{ trans_choice(':n is holding tools|:n are holding tools', $h = $people->filter(fn ($p) => $p->openLoans->isNotEmpty())->count(), ['n' => $h]) }}</p></x-slot:under>
<div class="orang-grid">
@foreach ($people as $p)@php($l = $p->openLoans->sortBy('due_on')->first())
<a class="orang-kad {{ $l?->isLate() ? 'lewat' : '' }} {{ $p->active ? '' : 'pudar' }}" href="{{ route('people.show', $p) }}"><span class="orang-muka"><x-face :u="$p" s="92" />@if ($l)<span><x-pic :i="$l->item" s="58" />@if (($n = $p->openLoans->count()) > 1)<b>{{ $n }}</b>@endif</span>@endif</span>
<strong>{{ $p->name }}@if ($p->isAdmin()) <small>Admin</small>@endif</strong><span>{{ ! $p->active ? __('Account closed') : ($l ? $p->openLoans->map(fn ($l) => $l->item->name)->take(2)->implode(', ').($p->openLoans->count() > 2 ? __(' and more') : '') : __('Not holding any tools')) }}</span>@if ($l)<b>{{ $l->dueText() }}</b>@endif</a>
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
