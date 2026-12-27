@if ($paginator->hasPages())
<nav class="muka" aria-label="{{ __('Pages') }}">
    @if ($paginator->previousPageUrl())<a class="btn lembut" href="{{ $paginator->previousPageUrl() }}">{{ __('Previous') }}</a>@endif
    @if ($paginator->hasMorePages())<a class="btn lembut" href="{{ $paginator->nextPageUrl() }}">{{ __('Next') }}</a>@endif
</nav>
@endif
