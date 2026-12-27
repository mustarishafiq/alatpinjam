<x-auth title="Lupa kata laluan" sub="Pautan akan dihantar ke e-mel kau. Ahli biasa boleh minta pautan terus daripada admin.">
<form method="post" class="borang">@csrf
    <label class="medan">E-mel<input type="email" name="email" required autocomplete="username" inputmode="email" value="{{ old('email') }}"></label>
    <button class="btn utama besar">Hantar pautan</button>
</form>
<p class="pintu-kaki">Dah ingat? <a href="{{ route('login') }}">Masuk</a></p>
</x-auth>
