<x-auth :title="$title" :sub="isset($team) ? __('Set your e-mail and password to join :team.', ['team' => $team]) : null">
<form method="post" action="{{ $action }}" class="borang">@csrf @if ($token)<input type="hidden" name="token" value="{{ $token }}">@endif
    <label class="medan">{{ __('E-mail') }}<input type="email" name="email" required autocomplete="username" inputmode="email" value="{{ old('email', $email) }}"></label>
    <x-password new />
    <button class="btn utama besar">{{ __('Save and log in') }}</button>
</form>
</x-auth>
