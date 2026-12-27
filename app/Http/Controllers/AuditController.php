<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\Item;
use App\Models\Location;
use App\Support\StockCheck;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function __construct(private StockCheck $check) {}

    public function index()
    {
        return view('audit.index', [
            'places' => Location::withCount(['items' => fn ($q) => $q->inUse()])->orderBy('name')->get(),
            'open' => Audit::whereNull('closed_at')->withCount(['rows as total' => fn ($q) => $q->where('expected', true), 'rows as found' => fn ($q) => $q->where('expected', true)->whereNotNull('found_at')])->get()->keyBy('location_id'),
            'last' => Audit::whereNotNull('closed_at')->toBase()->selectRaw('location_id, max(closed_at) as at')->groupBy('location_id')->pluck('at', 'location_id'),
            'past' => Audit::whereNotNull('closed_at')->with('user')->withCount([
                'rows as total' => fn ($q) => $q->where('expected', true), 'rows as found' => fn ($q) => $q->where('expected', true)->where('result', 'found'),
                'rows as missing' => fn ($q) => $q->where('result', 'missing'),
            ])->latest('closed_at')->latest('id')->simplePaginate(15),
        ]);
    }

    public function start(Request $r)
    {
        $place = Location::findOrFail((int) $r->validate(['location_id' => 'required|integer'])['location_id']);

        return redirect()->route('audit.show', $this->check->start($place, $r->user()));
    }

    public function show(Audit $audit)
    {
        $rows = $this->check->rows($audit);

        return view($audit->closed_at ? 'audit.result' : 'audit.count', ['audit' => $audit->load('user'), 'rows' => $rows, 'groups' => $rows->groupBy('result')]);
    }

    /** Dari kamera, kod yang ditaip, atau butang dalam senarai. */
    public function mark(Request $r, Audit $audit)
    {
        $d = $r->validate(['q' => 'required_without:item|nullable|string|max:300', 'item' => 'nullable|integer', 'here' => 'nullable|boolean']);
        $here = $r->boolean('here', true);
        $q = ItemController::clean($d['q'] ?? '');
        $item = isset($d['item']) ? Item::findOrFail($d['item']) : ItemController::find($q);
        if (! $item) {
            $why = "Kod \"$q\" tak ada dalam sistem.";

            return $r->expectsJson() ? response()->json(['message' => $why], 422) : back()->withErrors(['alat' => $why]);
        }
        [$row, $new] = $this->check->mark($audit, $item, $here);
        $rows = $audit->rows();
        $text = match (true) {
            ! $here => "{$item->name} {$item->code} dibuang daripada senarai dijumpai",
            ! $new => "{$item->name} {$item->code} dah dikira",
            $row->expected => "{$item->name} {$item->code} ada",
            default => "{$item->name} {$item->code} ada, tapi rekodnya di tempat lain",
        };
        if (! $r->expectsJson()) {
            return redirect()->route('audit.show', $audit)->with('ok', "$text.");
        }
        $row?->load(['item.openLoan.user', 'item.location']);

        return response()->json([
            'text' => $text, 'item' => $item->id, 'list' => $row === null ? null : ($row->found_at ? ($row->expected ? 'found' : 'extra') : 'todo'),
            'html' => $row ? view('audit.row', ['r' => $row, 'audit' => $audit])->render() : '',
            'found' => (clone $rows)->where('expected', true)->whereNotNull('found_at')->count(), 'extra' => (clone $rows)->where('expected', false)->count(),
        ]);
    }

    public function review(Audit $audit)
    {
        if ($audit->closed_at) {
            return redirect()->route('audit.show', $audit);
        }

        return view('audit.review', ['audit' => $audit, 'groups' => $this->check->rows($audit)->groupBy('result')]);
    }

    public function close(Request $r, Audit $audit)
    {
        $d = $r->validate(['lost' => 'nullable|array', 'lost.*' => 'integer']);
        $this->check->close($audit, $r->user(), array_map('intval', $d['lost'] ?? []), $r->boolean('fix'));

        return redirect()->route('audit.show', $audit)->with('ok', "Audit {$audit->place} dah tamat.");
    }

    public function destroy(Audit $audit)
    {
        abort_if($audit->closed_at !== null, 403, 'Audit yang dah tamat tak boleh dipadam.');
        $audit->delete();

        return redirect()->route('audit')->with('ok', 'Audit dah dibatalkan. Tiada rekod alat yang berubah.');
    }
}
