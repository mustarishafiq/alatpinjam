<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Kit;
use App\Models\Location;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KitController extends Controller
{
    public function index()
    {
        return view('kits.index', ['kits' => Kit::with('items.openLoan')->orderBy('name')->get()]);
    }

    public function show(Request $r, Kit $kit)
    {
        $kit->load(['items.openLoan.user', 'items.location', 'items.bookings.user', 'openLoans.item', 'openLoans.user', 'bookings.user', 'bookings.location']);
        $admin = $r->user()->isAdmin();

        return view('kits.show', [
            'booked' => $kit->bookings->groupBy('batch'), 'busy' => $kit->items->mapWithKeys(fn ($i) => [$i->id => self::busy($i)]),
            'kit' => $kit, 'held' => $kit->openLoans->groupBy('user_id'),
            'places' => Location::orderBy('name')->get(),
            'people' => $admin ? User::ours()->where('active', true)->orderBy('name')->get() : collect(),
            'qr' => $admin ? ItemController::qr($kit->url()) : null,
        ]);
    }

    public function create()
    {
        return $this->form(new Kit);
    }

    public function edit(Kit $kit)
    {
        return $this->form($kit);
    }

    public function store(Request $r)
    {
        return $this->save($r, new Kit(['tag' => Tag::freshValue()]));
    }

    public function update(Request $r, Kit $kit)
    {
        return $this->save($r, $kit);
    }

    public function destroy(Kit $kit)
    {
        $kit->delete();

        return redirect()->route('kits')->with('ok', __(':kit deleted. Its tools are kept.', ['kit' => $kit->name]));
    }

    public function label(Kit $kit)
    {
        return view('items.labels', ['back' => route('kits.show', $kit), 'labels' => collect([['code' => $kit->name, 'name' => trans_choice(':n tool|:n tools', $kit->items()->count(), ['n' => $kit->items()->count()]), 'qr' => ItemController::qr($kit->url())]])]);
    }

    /** Bila alat ni tak boleh ditempah: dari, hingga, sebab. Untuk borang sahaja; ToolDesk tetap menyemak. */
    private static function busy(Item $i): array
    {
        $l = $i->openLoan;
        $loan = $l ? [['', $l->isLate() ? '9999-12-31' : $l->due_on->toDateString(), $l->isLate()
            ? __('Not returned by :user yet', ['user' => $l->user->name]) : __('With :user until :date', ['user' => $l->user->name, 'date' => tarikh($l->due_on)])]] : [];

        return [...$loan, ...$i->bookings->map(fn ($b) => [$b->starts_on->toDateString(), $b->ends_on->toDateString(), $b->starts_on->eq($b->ends_on)
            ? __(':user booked :date', ['user' => $b->user->name, 'date' => tarikh($b->starts_on)])
            : __(':user booked :date to :date2', ['user' => $b->user->name, 'date' => tarikh($b->starts_on), 'date2' => tarikh($b->ends_on)])])];
    }

    private function form(Kit $kit)
    {
        return view('kits.form', ['kit' => $kit, 'picked' => $kit->exists ? $kit->items()->pluck('items.id')->all() : [], 'items' => Item::inUse()->with('location')->orderBy('name')->orderBy('code')->get()]);
    }

    private function save(Request $r, Kit $kit)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('kits')->where('team_id', $r->user()->team_id)->ignore($kit->id)],
            'notes' => 'nullable|string|max:500', 'items' => 'required|array|min:2|max:100', 'items.*' => 'integer',
        ], ['name.unique' => __('This kit name is already used.'), 'items.*' => __('Choose at least 2 tools, and no more than 100.')]);
        // Skop syarikat menapis id alat orang lain.
        $ids = Item::whereKey($d['items'])->pluck('id');
        DB::transaction(function () use ($kit, $d, $ids) {
            $kit->fill(['name' => $d['name'], 'notes' => $d['notes'] ?? null])->save();
            // Alat yang disimpan tak ada dalam borang, jadi jangan buang ia.
            $kit->items()->sync($ids->merge($kit->belongsToMany(Item::class)->where('items.status', 'retired')->pluck('items.id')));
        });

        return redirect()->route('kits.show', $kit)->with('ok', __(':kit saved.', ['kit' => $kit->name]));
    }
}
