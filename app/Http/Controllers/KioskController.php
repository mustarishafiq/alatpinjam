<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Kit;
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
        $kit = $q !== '' && ! $item ? Kit::where('tag', $q)->first() : null;
        $kit?->load(['items.openLoan.user', 'items.location', 'items.bookings.user', 'openLoans.item', 'openLoans.user']);
        $here = fn ($w) => $w->where('home_id', $place->id)->orWhere('location_id', $place->id);

        return view('kiosk', [
            'kiosk' => $kiosk, 'place' => $place, 'q' => $q, 'item' => $item, 'kit' => $kit,
            'people' => $kit || $item?->state() === 'ada' ? User::ours()->where('active', true)->orderBy('name')->get() : collect(),
            'places' => Location::orderBy('name')->get(),
            'kits' => $item || $kit ? collect() : Kit::whereHas('items', fn ($i) => $i->where($here))->with('items.openLoan')->orderBy('name')->get(),
            'list' => $item || $kit ? collect() : Item::where('status', 'ready')->whereNull('lost_at')->where($here)
                ->with(['openLoan.user', 'location'])->orderBy('name')->orderBy('code')->limit(200)->get(),
        ]);
    }

    public function take(Request $r, string $kiosk)
    {
        $item = Item::findOrFail($r->validate(['item' => 'required|integer'])['item']);
        [$who, $due, $to] = $this->trip($r);
        $this->desk->lend($item, $who, $due, $to);

        return redirect()->route('kiosk', $kiosk)->with('done', ['who' => $who->id, 'text' => __(':who took :item', ['who' => $who->name, 'item' => $item->name]), 'sub' => $this->dueText($due)]);
    }

    public function takeKit(Request $r, string $kiosk)
    {
        $d = $r->validate(['kit' => 'required|integer', 'items' => 'nullable|array|max:100', 'items.*' => 'integer']);
        $kit = Kit::findOrFail($d['kit']);
        [$who, $due, $to] = $this->trip($r);
        $n = $this->desk->lendKit($kit, $d['items'] ?? [], $who, $due, $to);

        return redirect()->route('kiosk', $kiosk)->with('done', ['who' => $who->id, 'text' => __(':who took :item', ['who' => $who->name, 'item' => $kit->name]), 'sub' => trans_choice(':n tool.|:n tools.', $n, ['n' => $n]).' '.$this->dueText($due)]);
    }

    public function returnKit(Request $r, string $kiosk)
    {
        $d = $r->validate(['kit' => 'required|integer', 'holder' => 'required|integer', 'items' => 'nullable|array|max:100', 'items.*' => 'integer',
            'broken' => 'nullable|array|max:100', 'broken.*' => 'integer', 'meter' => 'nullable|array', 'meter.*' => 'nullable|integer|min:0|max:9999999']);
        $kit = Kit::findOrFail($d['kit']);
        $who = User::ours()->findOrFail($d['holder']);
        $items = array_map('intval', $d['items'] ?? []);
        $broken = array_values(array_intersect(array_map('intval', $d['broken'] ?? []), $items));
        $n = $this->desk->returnKit($kit, $who, $items, $broken, $d['meter'] ?? [], ['location_id' => $r->attributes->get('place')->id]);
        $left = $kit->openLoans()->where('user_id', $who->id)->count();
        $sub = array_filter([$broken ? __('Put the damaged tools with the repairs.') : null, $left ? trans_choice(':n tool still with :user.|:n tools still with :user.', $left, ['n' => $left, 'user' => $who->name]) : null]);

        return redirect()->route('kiosk', $kiosk)->with('done', ['who' => $who->id, 'text' => trans_choice(':kit, :n tool returned|:kit, :n tools returned', $n, ['kit' => $kit->name, 'n' => $n]), 'sub' => implode(' ', $sub) ?: __('Thank you.')]);
    }

    /** @return array{0: User, 1: Carbon, 2: array} siapa, sampai bila, ke mana */
    private function trip(Request $r): array
    {
        $d = $r->validate(['user' => 'required|integer', 'location_id' => 'nullable|integer', 'days' => 'required|integer|in:0,1,3,7', 'pin' => 'nullable|string|max:6'],
            ['user.required' => __('Choose who is taking it.')]);
        $who = User::ours()->where('active', true)->findOrFail($d['user']);
        $this->checkPin($who, $d['pin'] ?? '');

        return [$who, today()->addDays((int) $d['days']), ['location_id' => ToolDesk::placeId($d['location_id'] ?? null)]];
    }

    private function dueText(Carbon $due): string
    {
        return __('Due back :istoday.', ['istoday' => $due->isToday() ? __('today') : tarikh($due, true)]);
    }

    public function giveBack(Request $r, string $kiosk)
    {
        $d = $r->validate(['item' => 'required|integer', 'condition' => 'required|in:baik,rosak', 'meter' => 'nullable|integer|min:0|max:9999999']);
        $item = Item::with('openLoan.user')->findOrFail($d['item']);
        $who = $item->openLoan?->user_id;
        $this->desk->giveBack($item, ['location_id' => $r->attributes->get('place')->id, 'meter' => $d['meter'] ?? null], null, $d['condition'] === 'rosak');

        return redirect()->route('kiosk', $kiosk)->with('done', ['who' => $who, 'text' => __(':item has been returned', ['item' => $item->name]), 'sub' => $d['condition'] === 'rosak' ? __('Marked as damaged. Put it with the repairs.') : ($item->shelf ? __('Put it on :shelf.', ['shelf' => $item->shelf]) : __('Thank you.'))]);
    }

    private function checkPin(User $u, string $pin): void
    {
        if (! $u->pin) {
            return;
        }
        $key = "pin:{$u->id}";
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['pin' => __('Too many tries. Wait 5 minutes.')]);
        }
        if (! Hash::check($pin, $u->pin)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['pin' => $pin === '' ? __('Enter the PIN for :u.', ['u' => $u->name]) : __('Wrong PIN.')]);
        }
        RateLimiter::clear($key);
    }
}
