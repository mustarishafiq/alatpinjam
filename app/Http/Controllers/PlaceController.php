<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Loan;
use App\Models\Location;
use App\Support\Photos;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlaceController extends Controller
{
    public function index()
    {
        return view('places', ['places' => Location::withCount('items')->orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $d = $this->input($r);
        $d['photo'] = Photos::store($r->file('photo'));
        Location::create($d);

        return redirect()->route('places')->with('ok', "{$d['name']} dah ditambah.");
    }

    public function update(Request $r, Location $location)
    {
        $d = $this->input($r, $location);
        if ($p = Photos::store($r->file('photo'))) {
            Photos::drop($location->photo);
            $d['photo'] = $p;
        }
        $location->update($d);

        return redirect()->route('places')->with('ok', 'Dah disimpan.');
    }

    public function destroy(Location $location)
    {
        if (Item::where('location_id', $location->id)->orWhere('home_id', $location->id)->exists() || Loan::open()->where('location_id', $location->id)->exists()) {
            return back()->withErrors(['alat' => "Masih ada alat di {$location->name}. Pindahkan dulu sebelum padam."]);
        }
        Photos::drop($location->photo);
        $location->delete();

        return redirect()->route('places')->with('ok', "{$location->name} dah dipadam.");
    }

    /** Hidupkan kaunter, tukar pautan, atau tutup. */
    public function kiosk(Request $r, Location $location)
    {
        $on = $r->boolean('on');
        $location->update(['kiosk_token' => $on ? Str::random(40) : null]);

        return back()->with('ok', $on ? 'Pautan kaunter dah sedia. Buka pada tablet di stor.' : 'Kaunter dah ditutup.');
    }

    private function input(Request $r, ?Location $l = null): array
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('locations')->where('team_id', $r->user()->team_id)->ignore($l?->id)],
            'kind' => ['required', Rule::in(array_keys(Location::KINDS))], 'address' => 'nullable|string|max:190',
            'lat' => 'nullable|required_with:lng|numeric|between:-90,90', 'lng' => 'nullable|required_with:lat|numeric|between:-180,180', 'photo' => Photos::RULES,
        ]);
        unset($d['photo']);

        return $d;
    }
}
