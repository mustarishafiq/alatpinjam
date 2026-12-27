<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Item;
use App\Models\Kit;
use App\Models\Loan;
use App\Models\Location;
use App\Models\ServicePlan;
use App\Models\User;
use App\Models\Wait;
use App\Support\Board;
use App\Support\Monthly;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function home(Request $r, Board $board)
    {
        $late = Loan::late()->with(['item', 'user', 'location'])->orderBy('due_on')->limit(20)->get();

        return view('home', [
            'mine' => $r->user()->openLoans()->with('item')->get(),
            'late' => $late,
            'ready' => Item::free()->count(),
            'free' => Item::free()->with(['openLoan', 'location'])->orderBy('name')->limit(10)->get(),
            'places' => Location::withCount('items')->orderBy('id')->limit(8)->get(),
            'recent' => Activity::stories()->with(['item', 'user', 'from', 'location'])->latest('id')->limit(4)->get(),
            'map' => $board->map(),
            'week' => $board->week(today(), 6),
            'any' => Item::exists(),
            'service' => $r->user()->isAdmin() ? ServicePlan::near()->with('item')->whereHas('item', fn ($q) => $q->inUse())->orderBy('due_on')->get()
                ->filter(fn ($p) => $p->stage($p->item->meter))->sortByDesc(fn ($p) => $p->stage($p->item->meter) === 'due')->values() : collect(),
        ]);
    }

    public function map(Board $board)
    {
        return view('map', ['map' => $board->map()]);
    }

    public function calendar(Request $r, Board $board)
    {
        try {
            $from = Carbon::createFromFormat('!Y-m-d', (string) $r->query('from'));
        } catch (\Throwable) {
            $from = today();
        }
        if ($from->lt(today()) || $from->gt(today()->addYear())) {
            $from = today();
        }

        return view('calendar', [
            'kits' => Kit::has('items')->orderBy('name')->get(['id', 'team_id', 'name']), 'from' => $from, 'week' => $board->week($from, null, $r->query('search')), 'places' => Location::orderBy('name')->get(),
            'people' => $r->user()->isAdmin() ? User::ours()->where('active', true)->orderBy('name')->get() : collect(),
        ]);
    }

    public function feed(Request $r)
    {
        return view('feed', [
            'out' => Loan::open()->with(['item', 'user'])->orderBy('due_on')->limit(30)->get(),
            'late' => Loan::late()->with(['item', 'user', 'location'])->orderBy('due_on')->limit(5)->get(),
            'posts' => Activity::stories()->with(['item.openLoan', 'user', 'from', 'by', 'location', 'comments.user'])->latest('id')->simplePaginate(15),
            'waits' => Wait::where('user_id', $r->user()->id)->pluck('item_id')->flip(),
        ]);
    }

    public function notices(Request $r)
    {
        $list = $r->user()->notices()->limit(60)->get();
        $r->user()->notices()->reorder()->whereNull('read_at')->update(['read_at' => now()]);

        return view('notices', ['list' => $list]);
    }

    public function reports()
    {
        $team = app(Tenant::class)->id;
        $since = now()->subDays(90);

        return view('reports', [
            'out' => Loan::open()->count(), 'lateN' => Loan::late()->count(),
            'total' => Item::inUse()->count(), 'repair' => Item::where('status', 'repair')->count(),
            'late' => Loan::late()->with(['item', 'user', 'location'])->orderBy('due_on')->get(),
            'top' => DB::table('loans')->join('items', 'items.id', '=', 'loans.item_id')->where('loans.team_id', $team)->where('taken_at', '>=', $since)
                ->selectRaw('items.id, items.name, items.code, count(*) as n')->groupBy('items.id', 'items.name', 'items.code')->orderByDesc('n')->orderBy('items.name')->limit(8)->get(),
            'idle' => Item::free()->with(['openLoan', 'location'])->whereDoesntHave('loans', fn ($q) => $q->where('taken_at', '>=', $since))->orderBy('name')->limit(8)->get(),
        ]);
    }

    public function month(Request $r)
    {
        $month = today()->startOfMonth();
        if (preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $q = is_string($r->query('month')) ? $r->query('month') : '')) {
            $month = Carbon::createFromFormat('!Y-m', $q)->min($month);
        }
        $m = new Monthly($month);

        return view('report-month', [
            'month' => $month, 'now' => $m->totals(), 'last' => (new Monthly($month->copy()->subMonth()))->totals(),
            'people' => $m->people(), 'costs' => $m->costs(), 'used' => $m->used(), 'replace' => $m->replace(),
            'noprice' => Item::inUse()->whereNull('price')->count(),
        ]);
    }

    public function csv()
    {
        return self::sheet('pinjaman', [__('Code'), __('Tools'), __('Borrower'), __('Location'), __('Purpose'), __('Taken'), __('Due'), __('Returned')],
            Loan::with(['item', 'user', 'location'])->lazyById(500)->map(fn ($l) => [
                $l->item->code, $l->item->name, $l->user->name, $l->location?->name, $l->purpose,
                $l->taken_at->format('Y-m-d H:i'), $l->due_on->format('Y-m-d'), $l->returned_at?->format('Y-m-d H:i'),
            ]));
    }

    public static function sheet(string $name, array $head, iterable $rows)
    {
        // Elak nilai yang bermula dengan = atau @ dijalankan sebagai formula oleh Excel.
        $safe = fn ($s) => is_string($s) && preg_match('/^[=+\-@\t\r]/', $s) ? "'".$s : $s;

        return response()->streamDownload(function () use ($safe, $head, $rows) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\u{FEFF}");
            fputcsv($o, $head, escape: '');
            foreach ($rows as $row) {
                fputcsv($o, array_map($safe, $row), escape: '');
            }
            fclose($o);
        }, $name.'-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
