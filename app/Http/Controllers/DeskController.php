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
use Illuminate\Validation\ValidationException;

class DeskController extends Controller
{
    public function __construct(private ToolDesk $desk) {}

    public function take(Request $r, Item $item)
    {
        [$who, $due] = $this->loanInput($r);
        $this->desk->lend($item, $who, $due, $this->details($r), $r->user());

        return redirect()->route('items.show', $item)->with('ok', __(':is. Due back :date.', ['is' => ($who->is($r->user()) ? __('You now have :item', ['item' => $item->name]) : __(':who took :item', ['who' => $who->name, 'item' => $item->name])), 'date' => tarikh($due)]));
    }

    public function handOver(Request $r, Item $item)
    {
        [$who, $due] = $this->loanInput($r);
        $this->desk->handOver($item, $who, $due, $this->details($r), $r->user());

        return redirect()->route('items.show', $item)->with('ok', __(':item has changed hands.', ['item' => $item->name]));
    }

    public function giveBack(Request $r, Item $item)
    {
        $loan = $item->openLoan()->first();
        abort_if($loan && $loan->user_id !== $r->user()->id && ! $r->user()->isAdmin(), 403, __('Only the borrower or an admin can return this tool.'));
        $meter = $r->validate(['meter' => 'nullable|integer|min:0|max:9999999']);
        $this->desk->giveBack($item, $this->details($r) + $meter, $r->user(), $r->input('condition') === 'rosak');

        return redirect()->route('items.show', $item)->with('ok', __(':item has been returned.', ['item' => $item->name]));
    }

    public function takeKit(Request $r, Kit $kit)
    {
        $ids = $this->ids($r, 'items');
        [$who, $due] = $this->loanInput($r);
        $n = $this->desk->lendKit($kit, $ids, $who, $due, $this->details($r), $r->user());

        return redirect()->route('kits.show', $kit)->with('ok', __(':is. Due back :date.', ['is' => ($who->is($r->user()) ? trans_choice('You now have :n tool|You now have :n tools', $n, ['n' => $n]) : trans_choice(':who took :n tool|:who took :n tools', $n, ['who' => $who->name, 'n' => $n])), 'date' => tarikh($due)]));
    }

    public function returnKit(Request $r, Kit $kit)
    {
        $holder = User::ours()->findOrFail((int) $r->input('holder'));
        abort_if($holder->id !== $r->user()->id && ! $r->user()->isAdmin(), 403, __('Only the borrower or an admin can return this kit.'));
        $m = $r->validate(['meter' => 'nullable|array', 'meter.*' => 'nullable|integer|min:0|max:9999999']);
        $ids = $this->ids($r, 'items');
        $n = $this->desk->returnKit($kit, $holder, $ids, $this->ids($r, 'broken'), $m['meter'] ?? [], $this->details($r), $r->user());
        $left = $kit->openLoans()->where('user_id', $holder->id)->count();

        return redirect()->route('kits.show', $kit)->with('ok', trans_choice(':n tool returned.|:n tools returned.', $n, ['n' => $n]).($left ? __(' :left still with :is.', ['left' => $left, 'is' => ($holder->is($r->user()) ? __('you') : $holder->name)]) : ''));
    }

    public function move(Request $r, Item $item)
    {
        $d = $this->details($r);
        if (! $d['location_id'] && ! isset($d['lat'])) {
            return back()->withErrors(['alat' => __('Choose a place or use the current location.')]);
        }
        $this->desk->move($item, $r->user(), $d);

        return redirect()->route('items.show', $item)->with('ok', __('Location updated.'));
    }

    public function broken(Request $r, Item $item)
    {
        $r->validate(['note' => 'required|string|max:500']);
        $d = $this->details($r);
        unset($d['location_id']);
        $this->desk->reportBroken($item, $r->user(), $d);

        return redirect()->route('items.show', $item)->with('ok', __('Report recorded. This tool cannot be borrowed until it is repaired.'));
    }

    public function fixed(Request $r, Item $item)
    {
        $this->desk->fixed($item, $r->user());

        return back()->with('ok', __(':item can be borrowed again.', ['item' => $item->name]));
    }

    public function wait(Request $r, Item $item)
    {
        $k = ['item_id' => $item->id, 'user_id' => $r->user()->id];
        if (Wait::where($k)->delete()) {
            return back()->with('ok', __('Cancelled.'));
        }
        Wait::insertOrIgnore($k + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('ok', __('You will get a notice when :item is returned.', ['item' => $item->name]));
    }

    public function remind(Request $r, Item $item)
    {
        $loan = $item->openLoan()->with('user')->first();
        if (! $loan) {
            return back()->withErrors(['alat' => __(':item has been returned.', ['item' => $item->name])]);
        }
        $new = Notice::tell($loan->user, fn () => __(':name asked you to return :item', ['name' => $r->user()->name, 'item' => $item->name]), route('items.show', $item, false), "minta-{$loan->id}-".today()->toDateString());

        $via = $new ? Alerts::ask($loan->user, $r->user(), $loan, $item) : [];
        $also = implode(__(' and '), array_map(fn ($c) => ['wa' => 'WhatsApp', 'mail' => __('e-mail')][$c], $via));

        return back()->with('ok', $new ? __('A notice was sent to :user:x', ['user' => $loan->user->name, 'x' => ($also ? __(', and also by :also.', ['also' => $also]) : '.')]) : __(':user has already been reminded today.', ['user' => $loan->user->name]));
    }

    public function book(Request $r, Item $item)
    {
        $this->desk->book($item, $this->person($r), ...$this->bookInput($r));

        return back()->with('ok', __(':item is booked.', ['item' => $item->name]));
    }

    public function bookKit(Request $r, Kit $kit)
    {
        $n = $this->desk->bookKit($kit, $this->ids($r, 'items'), $this->person($r), ...$this->bookInput($r));

        return redirect()->route('kits.show', $kit)->with('ok', trans_choice(':kit is booked, :n tool.|:kit is booked, :n tools.', $n, ['kit' => $kit->name, 'n' => $n]));
    }

    /** @return array{0: Carbon, 1: Carbon, 2: ?int} */
    private function bookInput(Request $r): array
    {
        $d = $r->validate([
            'from' => 'required|date_format:Y-m-d|after_or_equal:today', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'location_id' => 'nullable|integer', 'user_id' => 'nullable|integer',
        ]);
        $from = Carbon::parse($d['from']);
        $to = Carbon::parse($d['to']);
        if ($from->diffInDays($to) > 60 || $from->gt(today()->addYear())) {
            throw ValidationException::withMessages(['alat' => __('A booking can last up to 60 days and start within a year from now.')]);
        }

        return [$from, $to, ToolDesk::placeId($d['location_id'] ?? null)];
    }

    public function unbook(Request $r, Booking $booking)
    {
        abort_unless($booking->user_id === $r->user()->id || $r->user()->isAdmin(), 403);
        $all = $r->boolean('all') && $booking->batch;
        Booking::where($all ? ['batch' => $booking->batch] : ['id' => $booking->id])->where('status', 'active')->update(['status' => 'cancelled']);

        return back()->with('ok', __('Booking cancelled.'));
    }

    public function comment(Request $r, Activity $activity)
    {
        $d = $r->validate(['body' => 'required|string|max:500']);
        $activity->comments()->create($d + ['user_id' => $r->user()->id]);
        if ($activity->user_id !== $r->user()->id) {
            Notice::tell($activity->user, fn () => __(':name commented on your activity', ['name' => $r->user()->name]), route('feed', [], false)."#a{$activity->id}");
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
