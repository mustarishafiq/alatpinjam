<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Item;
use App\Models\Loan;
use App\Models\Location;
use App\Models\User;
use App\Models\Wait;
use App\Support\Board;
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
            'free' => Item::free()->with(['openLoan', 'location'])->orderBy('name')->limit(10)->get(),
            'places' => Location::withCount('items')->orderBy('id')->limit(8)->get(),
            'recent' => Activity::with(['item', 'user', 'from', 'location'])->latest('id')->limit(4)->get(),
            'map' => $board->map(),
            'week' => $board->week(today(), 6),
            'any' => Item::exists(),
        ]);
    }

    public function map(Board $board)
    {
        return view('map', ['map' => $board->map()]);
    }

    public function calendar(Request $r, Board $board)
    {
        try {
            $from = Carbon::createFromFormat('!Y-m-d', (string) $r->query('dari'));
        } catch (\Throwable) {
            $from = today();
        }
        if ($from->lt(today()) || $from->gt(today()->addYear())) {
            $from = today();
        }

        return view('calendar', [
            'from' => $from, 'week' => $board->week($from, null, $r->query('cari')), 'places' => Location::orderBy('name')->get(),
            'people' => $r->user()->isAdmin() ? User::ours()->where('active', true)->orderBy('name')->get() : collect(),
        ]);
    }

    public function feed(Request $r)
    {
        return view('feed', [
            'out' => Loan::open()->with(['item', 'user'])->orderBy('due_on')->limit(30)->get(),
            'late' => Loan::late()->with(['item', 'user', 'location'])->orderBy('due_on')->limit(5)->get(),
            'posts' => Activity::with(['item.openLoan', 'user', 'from', 'by', 'location', 'comments.user'])->latest('id')->simplePaginate(15),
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

    public function csv()
    {
        $safe = fn (?string $s) => $s !== null && preg_match('/^[=+\-@\t\r]/', $s) ? "'".$s : $s;

        return response()->streamDownload(function () use ($safe) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\u{FEFF}");
            fputcsv($o, ['Kod', 'Alat', 'Peminjam', 'Lokasi', 'Tujuan', 'Diambil', 'Perlu pulang', 'Dipulangkan'], escape: '');
            Loan::with(['item', 'user', 'location'])->lazyById(500)->each(fn ($l) => fputcsv($o, array_map($safe, [
                $l->item->code, $l->item->name, $l->user->name, $l->location?->name, $l->purpose,
                $l->taken_at->format('Y-m-d H:i'), $l->due_on->format('Y-m-d'), $l->returned_at?->format('Y-m-d H:i'),
            ]), escape: ''));
            fclose($o);
        }, 'pinjaman-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
