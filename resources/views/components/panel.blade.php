@props(['id', 'title'])
<dialog class="panel" id="{{ $id }}" aria-labelledby="{{ $id }}-t">
    <div class="panel-head"><h2 id="{{ $id }}-t">{{ $title }}</h2><button type="button" class="bulat" data-close aria-label="{{ __('Close') }}"><x-ico n="silang" /></button></div>
    {{ $slot }}
</dialog>
