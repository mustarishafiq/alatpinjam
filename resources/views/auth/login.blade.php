<x-auth title="{{ __('Who has the tools today?') }}" :sub="__('Log in to find, borrow or return tools.')">
<form method="post" class="borang">@csrf
    <label class="medan">{{ __('E-mail') }}<input type="email" name="email" required autocomplete="username" inputmode="email" value="{{ old('email') }}" placeholder="{{ __('name@company.com') }}"></label>
    <x-password />
    <button class="btn utama besar">{{ __('Log in') }}</button>
    <a class="lupa" href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
</form>
<p class="pintu-kaki">{{ __('No company account yet?') }} <a href="{{ route('register') }}">{{ __('Register a company') }}</a></p>
</x-auth>
