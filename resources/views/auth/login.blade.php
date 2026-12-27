<x-auth title="Siapa pegang alat hari ni?" sub="Masuk untuk tengok, ambil atau pulangkan alat.">
<form method="post" class="borang">@csrf
    <label class="medan">E-mel<input type="email" name="email" required autocomplete="username" inputmode="email" value="{{ old('email') }}" placeholder="nama@syarikat.com"></label>
    <x-password />
    <button class="btn utama besar">Masuk</button>
    <a class="lupa" href="{{ route('password.request') }}">Lupa kata laluan?</a>
</form>
<p class="pintu-kaki">Syarikat belum ada akaun? <a href="{{ route('register') }}">Daftar syarikat</a></p>
</x-auth>
