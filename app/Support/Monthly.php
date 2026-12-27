<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Item;
use App\Models\Loan;
use App\Models\ServiceLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Laporan satu bulan untuk syarikat yang sedang dilayan. */
class Monthly
{
    /** Kos servis setahun yang dah sampai bahagian ni daripada harga beli: lebih baik fikirkan ganti. */
    public const REPLACE_AT = 0.5;

    /** Rosak sekerap ni dalam setahun pun patut disemak, walaupun harga belum diisi. */
    public const BROKEN_AT = 3;

    private CarbonInterface $from;

    private CarbonInterface $to;

    public function __construct(CarbonInterface $month)
    {
        $this->from = $month->copy()->startOfMonth();
        $this->to = $month->copy()->endOfMonth();
    }

    /** @return array{loans: int, due: int, late: int, ontime: ?int, cost: float, broken: int} */
    public function totals(): array
    {
        $due = $this->due();
        $late = $due->filter(fn ($l) => self::lateDays($l) > 0)->count();

        return [
            'loans' => Loan::whereBetween('taken_at', [$this->from, $this->to])->count(), 'due' => $due->count(), 'late' => $late,
            'ontime' => $due->isEmpty() ? null : (int) floor(($due->count() - $late) / $due->count() * 100),
            'cost' => (float) $this->logs($this->from)->sum('cost'),
            'broken' => Activity::where('type', 'broken')->whereBetween('created_at', [$this->from, $this->to])->count(),
        ];
    }

    /** Dikira pada bulan alat sepatutnya dipulangkan. */
    public function people(): Collection
    {
        return $this->due()->groupBy('user_id')->map(function ($loans) {
            $days = $loans->map(fn ($l) => self::lateDays($l));

            return (object) ['user' => $loans->first()->user, 'due' => $loans->count(), 'late' => $days->filter()->count(), 'worst' => $days->max(),
                'open' => $loans->filter(fn ($l) => $l->isLate())->count()];
        })->filter(fn ($p) => $p->late)->sortBy([['late', 'desc'], ['worst', 'desc']])->values();
    }

    public function costs(): Collection
    {
        return $this->perItem($this->from)->filter(fn ($r) => $r->cost > 0)->sortByDesc('cost')->values();
    }

    public function used(): Collection
    {
        return Loan::whereBetween('taken_at', [$this->from, $this->to])->toBase()->selectRaw('item_id, count(*) as n')->groupBy('item_id')
            ->orderByDesc('n')->orderBy('item_id')->limit(5)->get()->pipe(function ($rows) {
                $items = Item::with(['openLoan', 'location'])->findMany($rows->pluck('item_id'))->keyBy('id');

                return $rows->map(fn ($r) => (object) ['item' => $items[$r->item_id], 'n' => (int) $r->n]);
            });
    }

    /** Alat yang patut difikirkan untuk diganti, ikut 12 bulan sehingga hujung bulan ni. */
    public function replace(): Collection
    {
        $since = $this->from->copy()->subMonthsNoOverflow(11);
        $costs = $this->perItem($since)->keyBy(fn ($r) => $r->item->id);
        $broken = Activity::where('type', 'broken')->whereBetween('created_at', [$since, $this->to])->toBase()
            ->selectRaw('item_id, count(*) as n')->groupBy('item_id')->pluck('n', 'item_id');
        $items = Item::inUse()->with(['openLoan', 'location'])->findMany($costs->keys()->merge($broken->filter(fn ($n) => $n >= self::BROKEN_AT)->keys())->unique());

        return $items->map(function ($i) use ($costs, $broken) {
            $cost = $costs[$i->id]->cost ?? 0.0;
            $price = (float) $i->price;

            return (object) ['item' => $i, 'cost' => $cost, 'share' => $price > 0 ? $cost / $price : null, 'broken' => (int) ($broken[$i->id] ?? 0)];
        })->filter(fn ($r) => ($r->share !== null && $r->share >= self::REPLACE_AT) || $r->broken >= self::BROKEN_AT)
            ->sortBy([fn ($a, $b) => ($b->share ?? 0) <=> ($a->share ?? 0), ['broken', 'desc']])->values();
    }

    private ?Collection $due = null;

    /** Pinjaman yang dah sampai tarikh pulang. Yang belum sampai masa tak dikira lagi. */
    private function due(): Collection
    {
        return $this->due ??= Loan::with('user')->whereDate('due_on', '>=', $this->from)->whereDate('due_on', '<=', $this->to)
            ->where(fn ($q) => $q->whereNotNull('returned_at')->orWhereDate('due_on', '<', today()))->get();
    }

    private static function lateDays(Loan $l): int
    {
        return max(0, (int) $l->due_on->diffInDays(($l->returned_at ?? now())->copy()->startOfDay(), false));
    }

    private function logs(CarbonInterface $since)
    {
        return ServiceLog::whereDate('done_on', '>=', $since)->whereDate('done_on', '<=', $this->to);
    }

    private function perItem(CarbonInterface $since): Collection
    {
        $rows = $this->logs($since)->toBase()->selectRaw('item_id, count(*) as n, sum(cost) as cost')->groupBy('item_id')->get();
        $items = Item::with(['openLoan', 'location'])->findMany($rows->pluck('item_id'))->keyBy('id');

        return $rows->map(fn ($r) => (object) ['item' => $items[$r->item_id], 'n' => (int) $r->n, 'cost' => (float) $r->cost]);
    }
}
