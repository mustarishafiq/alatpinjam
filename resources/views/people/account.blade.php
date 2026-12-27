<x-layout title="{{ __('Account') }}" tab="account" :back="route('home')">
<div class="sempit">
<form method="post" enctype="multipart/form-data" class="kad borang">@csrf @method('put')
    <div class="baris"><x-face :u="$me" s="72" /><div class="isi"><strong class="nama">{{ $me->name }}</strong><span>{{ $me->email }}</span></div></div>
    @can('admin')<label class="medan">{{ __('Company name') }}<input name="team" maxlength="80" value="{{ old('team', $me->team->name) }}"></label>@endcan
    <div class="dua"><label class="medan">{{ __('Name') }}<input name="name" required maxlength="80" value="{{ old('name', $me->name) }}"></label><label class="medan">{{ __('Phone') }}<input name="phone" type="tel" maxlength="20" value="{{ old('phone', $me->phone) }}"></label></div>
    <fieldset class="pilih peringatan"><legend>{{ __('Reminders outside the app') }}</legend><input type="hidden" name="alerts" value="1">
        <label class="suis"><input type="checkbox" name="wa_on" value="1" @checked(old('alerts') ? old('wa_on') : $me->wa_on)><span>WhatsApp<small>{{ __('I agree to receive tool reminders at the phone number above.') }}</small></span></label>
        <label class="suis"><input type="checkbox" name="mail_on" value="1" @checked(old('alerts') ? old('mail_on') : $me->mail_on)><span>{{ __('E-mail') }}<small>{{ $me->email }}</small></span></label></fieldset>
    <x-photo-input label="{{ __('Change photo') }}" />
    <label class="medan">{{ __('Kiosk PIN') }} <small>{{ $me->pin ? __('(already set, fill in to change)') : __('(4 to 6 digits)') }}</small><input name="pin" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" autocomplete="off"></label>
    <div class="dua"><label class="medan">{{ __('Current password') }}<input type="password" name="current" autocomplete="current-password"></label><label class="medan">{{ __('New password') }}<input type="password" name="password" minlength="8" autocomplete="new-password"></label></div>
    <button class="btn utama besar">{{ __('Save') }}</button>
</form>
@can('admin')<section class="kad senarai"><a class="baris" href="{{ route('places') }}"><i class="bulat hijau"><x-ico n="peta" s="20" /></i><div class="isi"><strong>{{ __('Places and kiosks') }}</strong><span>{{ __('Stores, sites, workshops and tablets') }}</span></div></a><a class="baris" href="{{ route('audit') }}"><i class="bulat hijau"><x-ico n="senarai" s="20" /></i><div class="isi"><strong>{{ __('Stock audit') }}</strong><span>{{ __('Count tools and find what is missing') }}</span></div></a><a class="baris" href="{{ route('service') }}"><i class="bulat hijau"><x-ico n="servis" s="20" /></i><div class="isi"><strong>{{ __('Tool service') }}</strong><span>{{ __('Schedules, records and costs') }}</span></div></a><a class="baris" href="{{ route('alerts') }}"><i class="bulat hijau"><x-ico n="loceng" s="20" /></i><div class="isi"><strong>{{ __('Reminders') }}</strong><span>{{ __('WhatsApp and e-mail sent') }}</span></div></a><a class="baris" href="{{ route('labels') }}"><i class="bulat hijau"><x-ico n="tag" s="20" /></i><div class="isi"><strong>{{ __('Print label') }}</strong><span>{{ __('QR and codes for every tool') }}</span></div></a></section>@endcan
<section class="kad bahasa-kad"><h2>{{ __('Language') }}</h2><x-lang /></section>
<form method="post" action="{{ route('logout') }}">@csrf<button class="btn halus besar"><x-ico n="keluar" />{{ __('Log out') }}</button></form>
</div>
</x-layout>
