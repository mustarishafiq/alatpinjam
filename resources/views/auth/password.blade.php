<x-auth :title="$title" :sub="isset($team) ? 'Tetapkan e-mel dan kata laluan untuk masuk ke '.$team.'.' : null">
<form method="post" action="{{ $action }}" class="borang">@csrf @if ($token)<input type="hidden" name="token" value="{{ $token }}">@endif
    <label class="medan">E-mel<input type="email" name="email" required autocomplete="username" inputmode="email" value="{{ old('email', $email) }}"></label>
    <x-password new />
    <button class="btn utama besar">Simpan dan masuk</button>
</form>
</x-auth>
