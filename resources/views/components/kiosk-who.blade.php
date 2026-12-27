@props(['people'])
<h2>{{ __('Who is taking it?') }}</h2>
<div class="kn-orang">@foreach ($people as $p)<label><input type="radio" name="user" value="{{ $p->id }}" required data-name="{{ \Illuminate\Support\Str::before($p->name, ' ') }}" @if($p->pin) data-pin @endif @checked((int) old('user') === $p->id)><x-face :u="$p" s="84" /><span>{{ $p->name }}</span></label>@endforeach</div>
