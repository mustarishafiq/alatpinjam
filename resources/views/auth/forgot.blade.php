<x-auth title="{{ __('Forgot password') }}" :sub="__('We will send a link to your e-mail. Members can also ask their admin for a link.')">
<form method="post" class="borang">@csrf
    <label class="medan">{{ __('E-mail') }}<input type="email" name="email" required autocomplete="username" inputmode="email" value="{{ old('email') }}"></label>
    <button class="btn utama besar">{{ __('Send link') }}</button>
</form>
<p class="pintu-kaki">{{ __('Remembered it?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
</x-auth>
