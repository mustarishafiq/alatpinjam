<?php

namespace App\Http\Middleware;

use App\Models\Location;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SetTenant
{
    public function handle(Request $request, Closure $next, string $mode = 'user')
    {
        $t = app(Tenant::class);
        if ($mode === 'kiosk') {
            $token = (string) $request->route('kiosk');
            $place = strlen($token) === 40 ? Location::withoutGlobalScope('team')->where('kiosk_token', $token)->first() : null;
            abort_unless($place !== null, 404);
            $t->id = $place->team_id;
            $t->kiosk = $token;
            $request->attributes->set('place', $place);

            return $next($request);
        }
        $user = $request->user();
        if (! $user->active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => __('This account is closed. Ask your company admin.')]);
        }
        $t->id = $user->team_id;

        return $next($request);
    }
}
