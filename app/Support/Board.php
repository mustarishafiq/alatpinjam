<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Location;
use Illuminate\Support\Carbon;

/** Data untuk peta dan kalendar. */
class Board
{
    public const HUES = 6;

    public function map(): array
    {
        $out = Item::whereHas('openLoan')->with(['openLoan.user', 'location'])->get();
        $pins = $out->map(fn (Item $i) => [
            'id' => $i->id, 'at' => $i->point(), 'item' => $i, 'loan' => $i->openLoan,
        ]);
        $places = Location::withCount(['items as free' => fn ($q) => $q->whereDoesntHave('openLoan')->whereNull('lost_at')])->orderBy('name')->get();

        return [
            'pins' => $pins->filter(fn ($p) => $p['at'])->values(),
            'lost' => $pins->reject(fn ($p) => $p['at'])->values(),
            'places' => $places,
        ];
    }

    /** Tujuh hari bermula $from. Setiap baris ada bar (guna, tempah, baiki) dan ruang kosong. */
    public function week(Carbon $from, ?int $limit = null, ?string $search = null): array
    {
        $end = $from->copy()->addDays(6);
        $q = Item::inUse()->whereNull('lost_at')->search($search)->with(['openLoan.user', 'location', 'bookings.user', 'bookings.location', 'bookings.kit'])->orderBy('name')->orderBy('code');
        if ($limit) {
            // Di dashboard, tunjuk hanya alat yang ada cerita minggu ini.
            $q->where(fn ($q) => $q->whereHas('openLoan')->orWhereHas('bookings', fn ($q) => $q->whereDate('starts_on', '<=', $end)))->limit($limit);
        }
        $items = $limit ? $q->get() : $q->paginate(40)->withQueryString();
        $rows = [];
        foreach ($items as $i) {
            $bars = [];
            $busy = [];
            $put = function (string $kind, Carbon $a, Carbon $b, $user, $id = null, $kit = null) use (&$bars, &$busy, $from, $end) {
                if ($b->lt($from) || $a->gt($end)) {
                    return;
                }
                $s = max(0, (int) $from->diffInDays($a, false));
                $e = min(6, (int) $from->diffInDays($b, false));
                $bars[] = ['kind' => $kind, 'start' => $s, 'len' => $e - $s + 1, 'user' => $user, 'id' => $id, 'kit' => $kit];
                foreach (range($s, $e) as $d) {
                    $busy[$d] = true;
                }
            };
            if ($l = $i->openLoan) {
                $l->isLate() ? $put('lewat', today(), $end->copy()->max(today()), $l->user) : $put('guna', today(), $l->due_on, $l->user);
            }
            if (! ($i->openLoan?->isLate())) {
                foreach ($i->bookings as $b) {
                    $put('tempah', $b->starts_on->copy()->max(today()), $b->ends_on, $b->user, $b->id, $b->kit?->name);
                }
            }
            if ($i->status === 'repair') {
                $put('baiki', today(), today(), null);
            }
            $gaps = [];
            $s = null;
            for ($d = 0; $d <= 7; $d++) {
                if ($d < 7 && empty($busy[$d])) {
                    $s ??= $d;
                } elseif ($s !== null) {
                    $gaps[] = ['start' => $s, 'len' => $d - $s, 'from' => $from->copy()->addDays($s), 'to' => $from->copy()->addDays($d - 1)];
                    $s = null;
                }
            }
            $rows[] = ['item' => $i, 'bars' => $bars, 'gaps' => $gaps];
        }

        return ['days' => collect(range(0, 6))->map(fn ($d) => $from->copy()->addDays($d)), 'rows' => $rows, 'items' => $items];
    }
}
