@if ($paginator->hasPages())
<nav class="muka" aria-label="Halaman">
    @if ($paginator->previousPageUrl())<a class="btn lembut" href="{{ $paginator->previousPageUrl() }}">Sebelum</a>@endif
    @if ($paginator->hasMorePages())<a class="btn lembut" href="{{ $paginator->nextPageUrl() }}">Seterusnya</a>@endif
</nav>
@endif
