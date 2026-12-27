<?php

namespace App\Support;

use App\Models\Audit;
use App\Models\AuditRow;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Audit stok: banding apa yang patut ada di satu tempat dengan apa yang betul-betul dijumpai. */
class StockCheck
{
    public function __construct(private ToolDesk $desk) {}

    /** Audit yang belum tamat di tempat sama disambung, bukan dimulakan semula. */
    public function start(Location $place, User $by): Audit
    {
        if ($a = Audit::where('open_key', $place->id)->first()) {
            return $a;
        }

        return DB::transaction(function () use ($place, $by) {
            $a = Audit::create(['location_id' => $place->id, 'open_key' => $place->id, 'place' => $place->name, 'user_id' => $by->id]);
            Item::inUse()->where('location_id', $place->id)->toBase()->pluck('id')
                ->chunk(500)->each(fn ($ids) => AuditRow::insert($ids->map(fn ($id) => ['audit_id' => $a->id, 'item_id' => $id, 'expected' => true])->values()->all()));

            return $a;
        });
    }

    /** @return array{0: ?AuditRow, 1: bool} baris, dan sama ada ia baru ditanda sekarang */
    public function mark(Audit $audit, Item $item, bool $here): array
    {
        return DB::transaction(function () use ($audit, $item, $here) {
            $this->lock($audit);
            if ($here) {
                AuditRow::insertOrIgnore(['audit_id' => $audit->id, 'item_id' => $item->id, 'expected' => false]);
            }
            $q = AuditRow::where('audit_id', $audit->id)->where('item_id', $item->id);
            $new = (bool) (clone $q)->when($here, fn ($q) => $q->whereNull('found_at'), fn ($q) => $q->whereNotNull('found_at'))->update(['found_at' => $here ? now() : null]);
            if (! $here) {
                (clone $q)->where('expected', false)->delete();
            }

            return [$q->first(), $new];
        });
    }

    /** Semua baris dengan keputusan setakat sekarang. @return Collection<int, AuditRow> */
    public function rows(Audit $audit): Collection
    {
        $rows = $audit->rows()->with(['item.openLoan.user', 'item.location'])->get();
        if (! $audit->closed_at) {
            $rows->each(fn ($r) => $r->fill($this->judge($audit, $r)));
        }

        return $rows->sortBy([['item.name', 'asc'], ['item.code', 'asc']])->values();
    }

    /** @param list<int> $lost id alat yang admin sahkan hilang */
    public function close(Audit $audit, User $by, array $lost, bool $fix): void
    {
        DB::transaction(function () use ($audit, $by, $lost, $fix) {
            $this->lock($audit);
            foreach ($this->rows($audit) as $r) {
                $r->save();
                $i = $r->item;
                if ($r->result === 'found') {
                    $this->desk->seen($i, $by, $r->found_at);
                } elseif ($r->result === 'extra' && $fix && ! $i->openLoan && $i->status !== 'retired') {
                    $this->desk->move($i, $by, ['location_id' => $audit->location_id, 'note' => __('Found during the stock audit')]);
                } elseif ($r->result === 'missing' && in_array($i->id, $lost, true)) {
                    $this->desk->lose($i, $by);
                }
            }
            $audit->update(['closed_at' => now(), 'open_key' => null]);
        });
    }

    /** @return array{result: string, was: ?string} */
    private function judge(Audit $audit, AuditRow $r): array
    {
        $i = $r->item;
        $here = $i->location_id === $audit->location_id;
        $loan = $i->openLoan;
        if ($r->found_at) {
            return $r->expected || ($here && ! $loan && $i->status !== 'retired') ? ['result' => 'found', 'was' => null]
                : ['result' => 'extra', 'was' => $loan ? __('Recorded as with :user', ['user' => $loan->user->name]) : ($i->status === 'retired' ? __('Recorded as retired') : __('Record: :x', ['x' => ($i->location?->name ?? __('no location recorded'))]))];
        }

        return match (true) {
            ! $here || $i->status === 'retired' || ($loan && $loan->taken_at->gte($audit->created_at)) => ['result' => 'moved', 'was' => $loan ? __('Taken by :user', ['user' => $loan->user->name]) : $i->location?->name],
            $loan !== null => ['result' => 'out', 'was' => __('Borrowed by :user', ['user' => $loan->user->name])],
            default => ['result' => 'missing', 'was' => null],
        };
    }

    private function lock(Audit $audit): void
    {
        // Tulis dahulu, supaya scan dan tamat tak boleh berlaku serentak dalam semua pangkalan data.
        // Bilangan baris tak boleh diharap: MariaDB pulangkan 0 kalau masa yang ditulis sama.
        Audit::whereKey($audit->id)->update(['updated_at' => now()]);
        if (! Audit::whereKey($audit->id)->whereNull('closed_at')->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['alat' => __('This audit is already finished.')]);
        }
    }
}
