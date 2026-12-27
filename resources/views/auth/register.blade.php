<x-auth title="Daftar syarikat" sub="Kau jadi admin. Lepas ni kau boleh tambah alat dan orang.">
<form method="post" class="borang">@csrf
    <label class="medan">Nama syarikat atau kumpulan<input name="team" required maxlength="80" autocomplete="organization" value="{{ old('team') }}"></label>
    <label class="medan">Nama kau<input name="name" required maxlength="80" autocomplete="name" value="{{ old('name') }}"></label>
    <label class="medan">E-mel<input type="email" name="email" required autocomplete="username" inputmode="email" value="{{ old('email') }}"></label>
    <x-password new />
    <button class="btn utama besar">Daftar</button>
</form>
<p class="pintu-kaki">Dah ada akaun? <a href="{{ route('login') }}">Masuk</a></p>
</x-auth>
