<x-auth title="{{ __('Register a company') }}" :sub="__('You will be the admin. After this you can add tools and people.')">
<form method="post" class="borang">@csrf
    <label class="medan">{{ __('Company or group name') }}<input name="team" required maxlength="80" autocomplete="organization" value="{{ old('team') }}"></label>
    <label class="medan">{{ __('Your name') }}<input name="name" required maxlength="80" autocomplete="name" value="{{ old('name') }}"></label>
    <label class="medan">{{ __('E-mail') }}<input type="email" name="email" required autocomplete="username" inputmode="email" value="{{ old('email') }}"></label>
    <x-password new />
    <button class="btn utama besar">{{ __('Register') }}</button>
</form>
<p class="pintu-kaki">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
</x-auth>
