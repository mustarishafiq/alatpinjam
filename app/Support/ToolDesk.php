<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Loan;
use App\Models\Location;
use App\Models\Notice;
use App\Models\User;
use App\Models\Wait;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Semua peraturan ambil, pulang, ambil alih dan tempah duduk di sini. */
class ToolDesk
{
    /** @param array{location_id?: ?int, purpose?: ?string, note?: ?string, photo?: ?string, lat?: ?float, lng?: ?float} $d */
    public function lend(Item $item, User $to, CarbonInterface $due, array $d = [], ?User $by = null): Loan
    {
        return DB::transaction(function () use ($item, $to, $due, $d, $by) {
            $item = $this->lock($item);
            if ($item->openLoan) {
                $this->no("{$item->name} dah diambil {$item->openLoan->user->name}.");
            }
            if ($item->status !== 'ready') {
                $this->no("{$item->name} sedang dibaiki.");
            }

            return $this->open($item, $to, $due, $d, $by, 'taken');
        });
    }

    /** Serah terus dari tangan ke tangan tanpa balik ke stor. */
    public function handOver(Item $item, User $to, CarbonInterface $due, array $d = [], ?User $by = null): Loan
    {
        return DB::transaction(function () use ($item, $to, $due, $d, $by) {
            $item = $this->lock($item);
            $old = $item->openLoan ?? $this->no("{$item->name} dah dipulangkan.");
            if ($old->user_id === $to->id) {
                $this->no("{$item->name} memang ada pada {$to->name}.");
            }
            $this->guardBookings($item, $to, $due);
            $old->update(['returned_at' => now(), 'open_key' => null]);
            $d['location_id'] ??= $old->location_id;
            $loan = $this->open($item->refresh(), $to, $due, $d, $by, 'handed', $old->user_id);
            Notice::tell($old->user_id, "{$to->name} dah ambil alih {$item->name}", route('items.show', $item, false));

            return $loan;
        });
    }

    public function giveBack(Item $item, array $d = [], ?User $by = null, bool $broken = false): void
    {
        DB::transaction(function () use ($item, $d, $by, $broken) {
            $item = $this->lock($item);
            $loan = $item->openLoan ?? $this->no("{$item->name} dah dipulangkan.");
            $loan->update(['returned_at' => now(), 'open_key' => null]);
            $d['location_id'] ??= $item->home_id;
            $this->log($item, $loan->user_id, 'returned', $d, $by);
            if ($broken) {
                $item->update(['status' => 'repair']);
                $this->log($item, $loan->user_id, 'broken', ['location_id' => $d['location_id'], 'note' => $d['note'] ?? null], $by);

                return;
            }
            $this->tellNext($item);
        });
    }

    public function move(Item $item, User $by, array $d): void
    {
        DB::transaction(function () use ($item, $by, $d) {
            $item = $this->lock($item);
            $item->openLoan?->update(['location_id' => $d['location_id'] ?? null]);
            $this->log($item, $by->id, 'moved', $d);
        });
    }

    public function reportBroken(Item $item, User $by, array $d): void
    {
        DB::transaction(function () use ($item, $by, $d) {
            $item = $this->lock($item);
            if ($item->openLoan) {
                $this->no("Pulangkan {$item->name} dulu, lepas tu pilih Ada rosak.");
            }
            $item->update(['status' => 'repair']);
            $this->log($item, $by->id, 'broken', $d + ['location_id' => $item->location_id]);
        });
    }

    public function fixed(Item $item, User $by): void
    {
        DB::transaction(function () use ($item, $by) {
            $item = $this->lock($item);
            $item->status === 'repair' || $this->no("{$item->name} tak ditanda rosak.");
            $item->update(['status' => 'ready']);
            $this->log($item, $by->id, 'fixed', ['location_id' => $item->home_id ?? $item->location_id]);
            $this->tellNext($item);
        });
    }

    public function book(Item $item, User $for, CarbonInterface $from, CarbonInterface $to, ?int $locationId): Booking
    {
        return DB::transaction(function () use ($item, $for, $from, $to, $locationId) {
            $item = $this->lock($item);
            $item->status === 'retired' && $this->no('Alat ni dah disimpan.');
            $loan = $item->openLoan;
            if ($loan && $loan->isLate()) {
                $this->no("{$item->name} masih belum dipulangkan oleh {$loan->user->name}.");
            }
            if ($loan && $loan->due_on->gte($from)) {
                $this->no("{$loan->user->name} pakai hingga ".tarikh($loan->due_on).'. Pilih tarikh selepas tu.');
            }
            $clash = $this->clash($item, $from, $to)->first();
            if ($clash) {
                $this->no("{$clash->user->name} dah tempah ".tarikh($clash->starts_on).' hingga '.tarikh($clash->ends_on).'.');
            }

            return Booking::create(['item_id' => $item->id, 'user_id' => $for->id, 'location_id' => $locationId, 'starts_on' => $from, 'ends_on' => $to]);
        });
    }

    private function open(Item $item, User $to, CarbonInterface $due, array $d, ?User $by, string $type, ?int $from = null): Loan
    {
        if ($due->lt(today())) {
            $this->no('Tarikh pulang tak boleh sebelum hari ini.');
        }
        $this->guardBookings($item, $to, $due);
        Booking::where('item_id', $item->id)->where('user_id', $to->id)->where('status', 'active')
            ->whereDate('starts_on', '<=', $due)->update(['status' => 'taken']);
        Wait::where('item_id', $item->id)->where('user_id', $to->id)->delete();
        $loan = Loan::create([
            'item_id' => $item->id, 'open_key' => $item->id, 'user_id' => $to->id, 'taken_at' => now(), 'due_on' => $due,
            'location_id' => $d['location_id'] ?? null, 'purpose' => $d['purpose'] ?? null,
        ]);
        $this->log($item, $to->id, $type, $d, $by, $from);

        return $loan;
    }

    private function guardBookings(Item $item, User $to, CarbonInterface $due): void
    {
        $b = $this->clash($item, today(), $due)->where('user_id', '!=', $to->id)->first();
        if ($b) {
            $this->no($b->starts_on->gt(today())
                ? "{$b->user->name} dah tempah mulai ".tarikh($b->starts_on).'. Pilih tarikh pulang sebelum tu.'
                : "{$b->user->name} dah tempah hingga ".tarikh($b->ends_on).'.');
        }
    }

    private function clash(Item $item, CarbonInterface $from, CarbonInterface $to)
    {
        return Booking::with('user')->where('item_id', $item->id)->where('status', 'active')
            ->whereDate('starts_on', '<=', $to)->whereDate('ends_on', '>=', $from)->orderBy('starts_on');
    }

    private function log(Item $item, int $userId, string $type, array $d, ?User $by = null, ?int $from = null): void
    {
        $gps = isset($d['lat'], $d['lng']);
        Activity::create([
            'item_id' => $item->id, 'user_id' => $userId, 'type' => $type, 'from_user_id' => $from,
            'by_user_id' => $by && $by->id !== $userId ? $by->id : null,
            'location_id' => $d['location_id'] ?? null, 'photo' => $d['photo'] ?? null, 'note' => $d['note'] ?? null,
            'lat' => $gps ? $d['lat'] : null, 'lng' => $gps ? $d['lng'] : null,
        ]);
        $item->update([
            'location_id' => $d['location_id'] ?? null, 'seen_at' => now(),
            'lat' => $gps ? $d['lat'] : null, 'lng' => $gps ? $d['lng'] : null,
        ]);
    }

    private function tellNext(Item $item): void
    {
        $url = route('items.show', $item, false);
        foreach (Wait::with('user')->where('item_id', $item->id)->get() as $w) {
            Notice::tell($w->user_id, "{$item->name} dah boleh diambil", $url);
            Alerts::ready($w->user, $item);
            $w->delete();
        }
        $b = $this->clash($item, today(), today()->addDay())->first();
        if ($b) {
            if (Notice::tell($b->user_id, "{$item->name} yang kau tempah dah sedia", $url, "sedia-{$b->id}")) {
                Alerts::ready($b->user, $item, "sedia-{$b->id}");
            }
        }
    }

    private function lock(Item $item): Item
    {
        // SQLite tiada SELECT FOR UPDATE. Tulis dahulu supaya orang kedua menunggu giliran.
        if (DB::getDriverName() === 'sqlite') {
            Item::whereKey($item->id)->toBase()->update(['updated_at' => now()]);
        }

        return Item::with('openLoan.user')->lockForUpdate()->findOrFail($item->id);
    }

    private function no(string $why): never
    {
        throw ValidationException::withMessages(['alat' => $why]);
    }

    public static function placeId(mixed $id): ?int
    {
        return $id ? Location::findOrFail((int) $id)->id : null;
    }
}
