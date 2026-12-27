<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use App\Support\ToolDesk;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Tablet di pintu stor. Tiada log masuk; pautannya sendiri ialah kunci. */
class KioskController extends Controller
{
    public function __construct(private ToolDesk $desk) {}

    public function show(Request $r, string $kiosk)
    {
        $q = ItemController::clean($r->query('q'));
        $place = $r->attributes->get('place');
        $item = $q !== '' ? ItemController::find($q) : null;
        $item?->load(['openLoan.user', 'location']);

        return view('kiosk', [
            'kiosk' => $kiosk, 'place' => $place, 'q' => $q, 'item' => $item,
            'people' => $item && $item->state() === 'ada' ? User::ours()->where('active', true)->orderBy('name')->get() : collect(),
            'places' => Location::orderBy('name')->get(),
            'list' => $item ? collect() : Item::where('status', 'ready')->whereNull('lost_at')->where(fn ($w) => $w->where('home_id', $place->id)->orWhere('location_id', $place->id))
                ->with(['openLoan.user', 'location'])->orderBy('name')->orderBy('code')->limit(200)->get(),
        ]);
    }

    public function take(Request $r, string $kiosk)
    {
        $d = $r->validate(['item' => 'required|integer', 'user' => 'required|integer', 'location_id' => 'nullable|integer', 'days' => 'required|integer|in:0,1,3,7', 'pin' => 'nullable|string|max:6'],
            ['user.required' => 'Pilih siapa yang ambil.']);
        $who = User::ours()->where('active', true)->findOrFail($d['user']);
        $this->checkPin($who, $d['pin'] ?? '');
        $item = Item::findOrFail($d['item']);
        $due = today()->addDays((int) $d['days']);
        $this->desk->lend($item, $who, $due, ['location_id' => ToolDesk::placeId($d['location_id'] ?? null)]);

        return redirect()->route('kiosk', $kiosk)->with('done', ['who' => $who->id, 'text' => "{$who->name} dah ambil {$item->name}", 'sub' => 'Pulangkan '.($due->isToday() ? 'hari ini' : tarikh(Carbon::parse($due), true)).'.']);
    }

    public function giveBack(Request $r, string $kiosk)
    {
        $d = $r->validate(['item' => 'required|integer', 'condition' => 'required|in:baik,rosak', 'meter' => 'nullable|integer|min:0|max:9999999']);
        $item = Item::with('openLoan.user')->findOrFail($d['item']);
        $who = $item->openLoan?->user_id;
        $this->desk->giveBack($item, ['location_id' => $r->attributes->get('place')->id, 'meter' => $d['meter'] ?? null], null, $d['condition'] === 'rosak');

        return redirect()->route('kiosk', $kiosk)->with('done', ['who' => $who, 'text' => "{$item->name} dah dipulangkan", 'sub' => $d['condition'] === 'rosak' ? 'Ditanda rosak. Letak di tempat baiki.' : ($item->shelf ? "Letak di {$item->shelf}." : 'Terima kasih.')]);
    }

    private function checkPin(User $u, string $pin): void
    {
        if (! $u->pin) {
            return;
        }
        $key = "pin:{$u->id}";
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['pin' => 'Terlalu banyak cubaan. Tunggu 5 minit.']);
        }
        if (! Hash::check($pin, $u->pin)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['pin' => $pin === '' ? "Masukkan PIN {$u->name}." : 'PIN tak betul.']);
        }
        RateLimiter::clear($key);
    }
}
