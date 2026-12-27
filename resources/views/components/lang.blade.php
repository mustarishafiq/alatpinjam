<form method="post" class="bahasa" role="group" aria-label="{{ __('Language') }}">@csrf
@foreach (config('app.locales') as $k => $n)<button formaction="{{ route('language', $k) }}" lang="{{ $k }}" @if (app()->getLocale() === $k) aria-current="true" @endif>{{ $n }}</button>@endforeach
</form>
