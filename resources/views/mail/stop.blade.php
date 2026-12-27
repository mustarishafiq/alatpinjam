<!doctype html><html lang="ms"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Peringatan e-mel | {{ config('app.name') }}</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head><body class="bare"><main class="ralat">
@if ($done)<h1>Dah dihentikan</h1><p>Kau tak akan terima e-mel peringatan lagi. Notis dalam app masih ada. Boleh dihidupkan semula dalam Akaun.</p><a class="btn utama" href="{{ url('/') }}">Buka app</a>
@else<h1>Berhenti terima e-mel?</h1><p>Kau masih akan nampak notis bila buka app.</p><form method="post"><button class="btn utama">Ya, berhenti</button></form>@endif
</main></body></html>
