@props(['name' => 'password', 'label' => __('Password'), 'new' => false])
<div class="medan sandi"><label for="{{ $name }}">{{ $label }}@if ($new) <small>{{ __('(8 characters or more)') }}</small>@endif</label>
    <div><input id="{{ $name }}" type="password" name="{{ $name }}" required @if($new) minlength="8" autocomplete="new-password" @else autocomplete="current-password" @endif><button type="button" data-tunjuk="{{ $name }}" aria-pressed="false">{{ __('Show') }}</button></div>
</div>
