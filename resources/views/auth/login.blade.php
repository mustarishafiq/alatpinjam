<x-auth title="Masuk"><form method="post" class="borang">@csrf
<label class="medan">E-mel<input type="email" name="email" required autocomplete="username" value="{{ old('email') }}"></label><label class="medan">Kata laluan<input type="password" name="password" required autocomplete="current-password"></label>
<button class="btn utama besar">Masuk</button></form><p class="kaki"><a href="{{ route('register') }}">Daftar syarikat</a><a href="{{ route('password.request') }}">Lupa kata laluan</a></p></x-auth>
