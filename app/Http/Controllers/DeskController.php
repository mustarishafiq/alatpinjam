<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Kit;
use App\Models\Notice;
use App\Models\User;
use App\Models\Wait;
use App\Support\Alerts;
use App\Support\Photos;
use App\Support\ToolDesk;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DeskController extends Controller
{
    public function __construct(private ToolDesk $desk) {}

    public function take(Request $r, Item $item)
    {
        [$who, $due] = $this->loanInput($r);
        $this->desk->lend($item, $who, $due, $this->details($r), $r->user());

        return redirect()->route('items.show', $item)->with('ok', ($who->is($r->user()) ? "{$item->name} dah ada pada kau" : "{$who->name} dah ambil {$item->name}").'. Pulangkan '.tarikh($due).'.');
    }

    public function handOver(Request $r, Item $item)
    {
        [$who, $due] = $this->loanInput($r);
        $this->desk->handOver($item, $who, $due, $this->details($r), $r->user());

        return redirect()->route('items.show', $item)->with('ok', "{$item->name} dah bertukar tangan.");
    }

    public function giveBack(Request $r, Item $item)
    {
        $loan = $item->openLoan()->first();
        abort_if($loan && $loan->user_id !== $r->user()->id && ! $r->user()->isAdmin(), 403, 'Hanya peminjam atau admin boleh pulangkan alat ni.');
        $meter = $r->validate(['meter' => 'nullable|integer|min:0|max:9999999']);
        $this->desk->giveBack($item, $this->details($r) + $meter, $r->user(), $r->input('condition') === 'rosak');

        return redirect()->route('items.show', $item)->with('ok', "{$item->name} dah dipulangkan.");
    }

    public function takeKit(Request $r, Kit $kit)
    {
        $ids = $this->ids($r, 'items');
        [$who, $due] = $this->loanInput($r);
        $n = $this->desk->lendKit($kit, $ids, $who, $due, $this->details($r), $r->user());

        return redirect()->route('kits.show', $kit)->with('ok', ($who->is($r->user()) ? "$n alat dah ada pada kau" : "{$who->name} dah ambil $n alat").'. Pulangkan '.tarikh($due).'.');
    }

    public function returnKit(Request $r, Kit $kit)
    {
        $holder = User::ours()->findOrFail((int) $r->input('holder'));
        abort_if($holder->id !== $r->user()->id && ! $r->user()->isAdmin(), 403, 'Hanya peminjam atau admin boleh pulangkan set ni.');
        $m = $r->validate(['meter' => 'nullable|array', 'meter.*' => 'nullable|integer|min:0|max:9999999']);
        $ids = $this->ids($r, 'items');
        $n = $this->desk->returnKit($kit, $holder, $ids, $this->ids($r, 'broken'), $m['meter'] ?? [], $this->details($r), $r->user());
        $left = $kit->openLoans()->where('user_id', $holder->id)->count();

        return redirect()->route('kits.show', $kit)->with('ok', "$n alat dah dipulangkan.".($left ? " $left lagi masih pada ".($holder->is($r->user()) ? 'kau' : $holder->name).'.' : ''));
    }

    public function move(Request $r, Item $item)
    {
        $d = $this->details($r);
        if (! $d['location_id'] && ! isset($d['lat'])) {
            return back()->withErrors(['alat' => 'Pilih tempat atau guna lokasi semasa.']);
        }
        $this->desk->move($item, $r->user(), $d);

        return redirect()->route('items.show', $item)->with('ok', 'Lokasi dah dikemas kini.');
    }

    public function broken(Request $r, Item $item)
    {
        $r->validate(['note' => 'required|string|max:500']);
        $d = $this->details($r);
        unset($d['location_id']);
        $this->desk->reportBroken($item, $r->user(), $d);

        return redirect()->route('items.show', $item)->with('ok', 'Laporan dah direkod. Alat ni tak boleh dipinjam sampai siap dibaiki.');
    }

    public function fixed(Request $r, Item $item)
    {
        $this->desk->fixed($item, $r->user());

        return back()->with('ok', "{$item->name} dah boleh dipinjam semula.");
    }

    public function wait(Request $r, Item $item)
    {
        $k = ['item_id' => $item->id, 'user_id' => $r->user()->id];
        if (Wait::where($k)->delete()) {
            return back()->with('ok', 'Dah dibatalkan.');
        }
        Wait::insertOrIgnore($k + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('ok', "Kau akan dapat notis bila {$item->name} dipulangkan.");
    }

    public function remind(Request $r, Item $item)
    {
        $loan = $item->openLoan()->with('user')->first();
        if (! $loan) {
            return back()->withErrors(['alat' => "{$item->name} dah dipulangkan."]);
        }
        $new = Notice::tell($loan->user_id, "{$r->user()->name} minta kau pulangkan {$item->name}", route('items.show', $item, false), "minta-{$loan->id}-".today()->toDateString());

        $via = $new ? Alerts::ask($loan->user, $r->user(), $loan, $item) : [];
        $also = implode(' dan ', array_map(fn ($c) => ['wa' => 'WhatsApp', 'mail' => 'e-mel'][$c], $via));

        return back()->with('ok', $new ? "Notis dah dihantar kepada {$loan->user->name}".($also ? ", dan dihantar juga melalui $also." : '.') : "{$loan->user->name} dah diingatkan hari ni.");
    }

    public function book(Request $r, Item $item)
    {
        $d = $r->validate([
            'from' => 'required|date_format:Y-m-d|after_or_equal:today', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'location_id' => 'nullable|integer', 'user_id' => 'nullable|integer',
        ]);
        $from = Carbon::parse($d['from']);
        $to = Carbon::parse($d['to']);
        if ($from->diffInDays($to) > 60 || $from->gt(today()->addYear())) {
            return back()->withErrors(['alat' => 'Tempahan paling lama 60 hari, dan paling awal setahun dari sekarang.']);
        }
        $this->desk->book($item, $this->person($r), $from, $to, ToolDesk::placeId($d['location_id'] ?? null));

        return back()->with('ok', "{$item->name} dah ditempah.");
    }

    public function unbook(Request $r, Booking $booking)
    {
        abort_unless($booking->user_id === $r->user()->id || $r->user()->isAdmin(), 403);
        if ($booking->status === 'active') {
            $booking->update(['status' => 'cancelled']);
        }

        return back()->with('ok', 'Tempahan dah dibatalkan.');
    }

    public function comment(Request $r, Activity $activity)
    {
        $d = $r->validate(['body' => 'required|string|max:500']);
        $activity->comments()->create($d + ['user_id' => $r->user()->id]);
        if ($activity->user_id !== $r->user()->id) {
            Notice::tell($activity->user_id, "{$r->user()->name} komen pada aktiviti kau", route('feed', [], false)."#a{$activity->id}");
        }

        return redirect(url()->previous(route('feed'))."#a{$activity->id}");
    }

    /** @return array{0: User, 1: Carbon} */
    private function loanInput(Request $r): array
    {
        $d = $r->validate(['due' => 'required|date_format:Y-m-d|after_or_equal:today|before_or_equal:+1 year', 'user_id' => 'nullable|integer']);

        return [$this->person($r), Carbon::parse($d['due'])];
    }

    /** @return list<int> */
    private function ids(Request $r, string $key): array
    {
        return array_map('intval', $r->validate([$key => 'nullable|array|max:100', "$key.*" => 'integer'])[$key] ?? []);
    }

    /** Admin boleh rekod untuk orang lain. Ahli biasa hanya untuk diri sendiri. */
    private function person(Request $r): User
    {
        $id = (int) $r->input('user_id');

        return $id && $r->user()->isAdmin() ? User::ours()->where('active', true)->findOrFail($id) : $r->user();
    }

    private function details(Request $r): array
    {
        $d = $r->validate([
            'location_id' => 'nullable|integer', 'purpose' => 'nullable|string|max:120', 'note' => 'nullable|string|max:500',
            'lat' => 'nullable|required_with:lng|numeric|between:-90,90', 'lng' => 'nullable|required_with:lat|numeric|between:-180,180', 'photo' => Photos::RULES,
        ]);
        $d['location_id'] = ToolDesk::placeId($d['location_id'] ?? null);
        $d['photo'] = Photos::store($r->file('photo'));

        return $d;
    }
}
