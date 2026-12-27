@props(['name' => 'password', 'label' => 'Kata laluan', 'new' => false])
<div class="medan sandi"><label for="{{ $name }}">{{ $label }}@if ($new) <small>(8 aksara atau lebih)</small>@endif</label>
    <div><input id="{{ $name }}" type="password" name="{{ $name }}" required @if($new) minlength="8" autocomplete="new-password" @else autocomplete="current-password" @endif><button type="button" data-tunjuk="{{ $name }}" aria-pressed="false">Tunjuk</button></div>
</div>
