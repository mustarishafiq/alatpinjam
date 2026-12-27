<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Kit;
use App\Models\Loan;
use App\Models\Location;
use App\Models\Notice;
use App\Models\ServiceLog;
use App\Models\User;
use App\Models\Wait;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
                $this->no(__(':item was already taken by :user.', ['item' => $item->name, 'user' => $item->openLoan->user->name]));
            }
            if ($item->status !== 'ready') {
                $this->no(__(':item is being repaired.', ['item' => $item->name]));
            }
            if ($item->lost_at) {
                $this->no(__(':item is marked lost. Update its location first if you found it.', ['item' => $item->name]));
            }
            if ($item->blocked()) {
                $this->no(__(':item needs a service before it can be borrowed.', ['item' => $item->name]));
            }

            return $this->open($item, $to, $due, $d, $by, 'taken');
        });
    }

    /**
     * Semua atau tiada: kalau satu alat baru saja diambil orang lain, tiada yang direkod.
     *
     * @param  list<int>  $ids
     */
    public function lendKit(Kit $kit, array $ids, User $to, CarbonInterface $due, array $d = [], ?User $by = null): int
    {
        return $this->together($kit, $kit->items()->whereKey($ids)->get(), 'taken',
            fn (Item $i) => $this->lend($i, $to, $due, $d + ['kit' => $kit], $by));
    }

    /**
     * @param  list<int>  $ids  alat yang betul-betul dipulangkan; yang lain kekal pada peminjam
     * @param  list<int>  $broken
     * @param  array<int, ?int>  $meters
     */
    public function returnKit(Kit $kit, User $holder, array $ids, array $broken, array $meters, array $d, ?User $by = null): int
    {
        $loans = $kit->openLoans()->where('user_id', $holder->id)->whereIn('item_id', $ids)->with('item')->get()->keyBy('item_id');

        return $this->together($kit, $loans->pluck('item'), 'returned', fn (Item $i) => $this->giveBack($i,
            $d + ['kit' => $kit, 'loan' => $loans[$i->id]->id, 'meter' => $meters[$i->id] ?? null], $by, in_array($i->id, $broken, true)));
    }

    /** Serah terus dari tangan ke tangan tanpa balik ke stor. */
    public function handOver(Item $item, User $to, CarbonInterface $due, array $d = [], ?User $by = null): Loan
    {
        return DB::transaction(function () use ($item, $to, $due, $d, $by) {
            $item = $this->lock($item);
            $old = $item->openLoan ?? $this->no(__(':item has been returned.', ['item' => $item->name]));
            if ($old->user_id === $to->id) {
                $this->no(__(':item is already with :to.', ['item' => $item->name, 'to' => $to->name]));
            }
            $this->guardBookings($item, $to, $due);
            $old->update(['returned_at' => now(), 'open_key' => null]);
            $d['location_id'] ??= $old->location_id;
            $loan = $this->open($item->refresh(), $to, $due, $d, $by, 'handed', $old->user_id);
            Notice::tell($old->user, fn () => __(':to took over :item', ['to' => $to->name, 'item' => $item->name]), route('items.show', $item, false));

            return $loan;
        });
    }

    public function giveBack(Item $item, array $d = [], ?User $by = null, bool $broken = false): void
    {
        DB::transaction(function () use ($item, $d, $by, $broken) {
            $item = $this->lock($item);
            $loan = $item->openLoan ?? $this->no(__(':item has been returned.', ['item' => $item->name]));
            if (isset($d['loan']) && $d['loan'] !== $loan->id) {
                $this->no(__('It has changed hands. Reload and try again.'));
            }
            if (isset($d['meter'])) {
                if ($d['meter'] < (int) $item->meter) {
                    $this->no(__('The last meter reading was :n hours. Check the reading you entered.', ['n' => number_format($item->meter)]));
                }
                $item->update(['meter' => $d['meter']]);
            }
            $loan->update(['returned_at' => now(), 'open_key' => null]);
            $d['location_id'] ??= $item->home_id;
            $this->log($item, $loan->user_id, 'returned', $d, $by);
            if ($broken) {
                $item->update(['status' => 'repair']);
                $this->log($item, $loan->user_id, 'broken', ['location_id' => $d['location_id'], 'note' => $d['note'] ?? null], $by);
                $this->tellKit($this->nextBooking($item));

                return;
            }
            $this->tellNext($item);
        });
    }

    public function move(Item $item, User $by, array $d): void
    {
        DB::transaction(function () use ($item, $by, $d) {
            $item = $this->lock($item);
            $lost = $item->lost_at !== null;
            $item->openLoan?->update(['location_id' => $d['location_id'] ?? null]);
            $this->log($item, $by->id, $lost ? 'refound' : 'moved', $d);
            if ($lost) {
                $this->tellNext($item);
            }
        });
    }

    /** Disahkan ada di tempat yang direkod, contohnya semasa audit. */
    public function seen(Item $item, User $by, CarbonInterface $at): void
    {
        if ($item->lost_at) {
            $this->move($item, $by, ['location_id' => $item->location_id]);
        } else {
            $item->update(['seen_at' => $at]);
        }
    }

    public function lose(Item $item, User $by): void
    {
        DB::transaction(function () use ($item, $by) {
            $item = $this->lock($item);
            if (! $item->openLoan && ! $item->lost_at) {
                $item->update(['lost_at' => now()]);
                Activity::create(['item_id' => $item->id, 'user_id' => $by->id, 'type' => 'lost', 'location_id' => $item->location_id]);
            }
        });
    }

    public function reportBroken(Item $item, User $by, array $d): void
    {
        DB::transaction(function () use ($item, $by, $d) {
            $item = $this->lock($item);
            if ($item->openLoan) {
                $this->no(__('Return :item first, then choose Damaged.', ['item' => $item->name]));
            }
            $item->update(['status' => 'repair']);
            $this->log($item, $by->id, 'broken', $d + ['location_id' => $item->location_id]);
        });
    }

    public function fixed(Item $item, User $by): void
    {
        DB::transaction(function () use ($item, $by) {
            $item = $this->lock($item);
            $item->status === 'repair' || $this->no(__(':item is not marked as damaged.', ['item' => $item->name]));
            $item->update(['status' => 'ready']);
            $this->log($item, $by->id, 'fixed', ['location_id' => $item->home_id ?? $item->location_id]);
            $this->tellNext($item);
        });
    }

    /** @param array{plans?: ?array, other?: ?string, done_on: string, hours?: ?int, cost?: mixed, vendor?: ?string, note?: ?string, photo?: ?string} $d */
    public function service(Item $item, User $by, array $d, bool $ready = false): ServiceLog
    {
        return DB::transaction(function () use ($item, $by, $d, $ready) {
            $item = $this->lock($item);
            $was = $item->state();
            $on = Carbon::parse($d['done_on']);
            $hours = isset($d['hours']) ? (int) $d['hours'] : null;
            $plans = $item->plans()->whereKey($d['plans'] ?? [])->get();
            $work = $plans->pluck('name')->push($d['other'] ?? null)->filter()->implode(', ');
            $work !== '' || $this->no(__('Choose or write what service was done.'));
            if ($hours === null && $plans->contains(fn ($p) => $p->every_hours !== null)) {
                $this->no(__('Fill in the hour meter so the next service can be worked out.'));
            }
            foreach ($plans as $p) {
                // Rekod lama yang baru dimasukkan tak mengundurkan jadual semasa.
                if ($on->gte($p->last_on)) {
                    $p->startFrom($on, $p->every_hours ? $hours : null)->save();
                }
            }
            if ($hours !== null && $item->meter !== null && $hours > $item->meter) {
                $item->update(['meter' => $hours]);
            }
            $log = ServiceLog::create(['item_id' => $item->id, 'user_id' => $by->id, 'work' => $work, 'done_on' => $on, 'hours' => $hours,
                'cost' => $d['cost'] ?? null, 'vendor' => $d['vendor'] ?? null, 'note' => $d['note'] ?? null, 'photo' => $d['photo'] ?? null]);
            // Lokasi alat tak berubah, jadi tak guna log().
            Activity::create(['item_id' => $item->id, 'user_id' => $by->id, 'type' => 'serviced', 'note' => $work, 'location_id' => $item->location_id]);
            if ($ready && $item->status === 'repair') {
                $item->update(['status' => 'ready']);
                $this->log($item, $by->id, 'fixed', ['location_id' => $item->home_id ?? $item->location_id]);
            }
            if ($was !== 'ada') {
                $this->tellNext($item);
            }

            return $log;
        });
    }

    public function book(Item $item, User $for, CarbonInterface $from, CarbonInterface $to, ?int $locationId, array $more = []): Booking
    {
        return DB::transaction(function () use ($item, $for, $from, $to, $locationId, $more) {
            $item = $this->lock($item);
            $item->status === 'retired' && $this->no(__('This tool is retired.'));
            $item->lost_at && $this->no(__(':item is marked lost.', ['item' => $item->name]));
            $loan = $item->openLoan;
            if ($loan && $loan->isLate()) {
                $this->no(__(':item has not been returned by :user yet.', ['item' => $item->name, 'user' => $loan->user->name]));
            }
            if ($loan && $loan->due_on->gte($from)) {
                $this->no(__(':user has it until :date. Choose a later date.', ['user' => $loan->user->name, 'date' => tarikh($loan->due_on)]));
            }
            $clash = $this->clash($item, $from, $to)->first();
            if ($clash) {
                $this->no(__(':user has booked it from :date to :date2.', ['user' => $clash->user->name, 'date' => tarikh($clash->starts_on), 'date2' => tarikh($clash->ends_on)]));
            }

            return Booking::create($more + ['item_id' => $item->id, 'user_id' => $for->id, 'location_id' => $locationId, 'starts_on' => $from, 'ends_on' => $to]);
        });
    }

    /**
     * Semua atau tiada, tapi setiap alat yang bertembung disebut supaya tak perlu cuba satu-satu.
     *
     * @param  list<int>  $ids
     */
    public function bookKit(Kit $kit, array $ids, User $for, CarbonInterface $from, CarbonInterface $to, ?int $locationId): int
    {
        $items = $kit->items()->whereKey($ids)->get()->sortBy('id');
        $items->isEmpty() && $this->no(__('Choose at least one tool.'));

        return DB::transaction(function () use ($kit, $items, $for, $from, $to, $locationId) {
            $more = ['kit_id' => $kit->id, 'batch' => (string) Str::ulid()];
            $why = [];
            foreach ($items as $i) {
                try {
                    $this->book($i, $for, $from, $to, $locationId, $more);
                } catch (ValidationException $e) {
                    $why[] = "{$i->name} {$i->code}: {$e->getMessage()}";
                }
            }
            if ($why) {
                throw ValidationException::withMessages(['alat' => $why]);
            }

            return $items->count();
        });
    }

    /** Buat perkara sama pada setiap alat, kemudian jadikan satu cerita dalam aktiviti. */
    private function together(Kit $kit, Collection $items, string $type, callable $do): int
    {
        $items->isEmpty() && $this->no(__('Choose at least one tool.'));

        return DB::transaction(function () use ($kit, $items, $type, $do) {
            $made = [];
            // Kunci ikut susunan id supaya dua set yang berkongsi alat tak saling menunggu.
            foreach ($items->sortBy('id') as $i) {
                try {
                    $do($i);
                } catch (ValidationException $e) {
                    $this->no("{$i->name} {$i->code}: {$e->getMessage()}");
                }
                $made[] = Activity::where('item_id', $i->id)->where('type', $type)->latest('id')->value('id');
            }
            if (count($made) > 1) {
                $lead = array_shift($made);
                Activity::whereKey($lead)->update(['kit' => $kit->name, 'kit_size' => count($made) + 1]);
                Activity::whereKey($made)->update(['lead_id' => $lead]);
            }

            return $items->count();
        });
    }

    private function open(Item $item, User $to, CarbonInterface $due, array $d, ?User $by, string $type, ?int $from = null): Loan
    {
        if ($due->lt(today())) {
            $this->no(__('The return date cannot be before today.'));
        }
        $this->guardBookings($item, $to, $due);
        Booking::where('item_id', $item->id)->where('user_id', $to->id)->where('status', 'active')
            ->whereDate('starts_on', '<=', $due)->update(['status' => 'taken']);
        Wait::where('item_id', $item->id)->where('user_id', $to->id)->delete();
        $loan = Loan::create([
            'item_id' => $item->id, 'open_key' => $item->id, 'user_id' => $to->id, 'taken_at' => now(), 'due_on' => $due,
            'location_id' => $d['location_id'] ?? null, 'purpose' => $d['purpose'] ?? null, 'kit_id' => isset($d['kit']) ? $d['kit']->id : null,
        ]);
        $this->log($item, $to->id, $type, $d, $by, $from);

        return $loan;
    }

    private function guardBookings(Item $item, User $to, CarbonInterface $due): void
    {
        $b = $this->clash($item, today(), $due)->where('user_id', '!=', $to->id)->first();
        if ($b) {
            $this->no($b->starts_on->gt(today())
                ? __(':user has booked it from :date. Choose an earlier return date.', ['user' => $b->user->name, 'date' => tarikh($b->starts_on)])
                : __(':user has booked it until :date.', ['user' => $b->user->name, 'date' => tarikh($b->ends_on)]));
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
            'kit' => isset($d['kit']) ? $d['kit']->name : null,
            'location_id' => $d['location_id'] ?? null, 'photo' => $d['photo'] ?? null, 'note' => $d['note'] ?? null,
            'lat' => $gps ? $d['lat'] : null, 'lng' => $gps ? $d['lng'] : null,
        ]);
        $item->update([
            'location_id' => $d['location_id'] ?? null, 'seen_at' => now(), 'lost_at' => null,
            'lat' => $gps ? $d['lat'] : null, 'lng' => $gps ? $d['lng'] : null,
        ]);
    }

    private function tellNext(Item $item): void
    {
        if ($item->fresh()->state() !== 'ada') {
            return;
        }
        $url = route('items.show', $item, false);
        foreach (Wait::with('user')->where('item_id', $item->id)->get() as $w) {
            Notice::tell($w->user, fn () => __(':item is ready to borrow', ['item' => $item->name]), $url);
            Alerts::ready($w->user, $item);
            $w->delete();
        }
        $b = $this->nextBooking($item);
        if ($b && ! $this->tellKit($b)) {
            if (Notice::tell($b->user, fn () => __(':item, which you booked, is ready', ['item' => $item->name]), $url, "sedia-{$b->id}")) {
                Alerts::ready($b->user, $item, "sedia-{$b->id}");
            }
        }
    }

    private function nextBooking(Item $item): ?Booking
    {
        return $this->clash($item, today(), today()->addDay())->with('kit')->first();
    }

    /** Satu notis untuk satu set, selepas alat terakhir yang masih dipinjam dipulangkan. Pulangkan false kalau bukan tempahan set. */
    private function tellKit(?Booking $b): bool
    {
        if (! $b?->kit) {
            return false;
        }
        $items = Booking::with('item.openLoan')->where('batch', $b->batch)->where('status', 'active')->get()->pluck('item');
        if ($items->contains(fn ($i) => $i->openLoan !== null)) {
            return true;
        }
        $n = $items->count();
        $ok = $items->filter(fn ($i) => $i->state() === 'ada')->count();
        $text = fn () => $ok === $n ? __(':item, which you booked, is ready', ['item' => $b->kit->name])
            : __(':kit, which you booked, has :ok of :n tools ready', ['kit' => $b->kit->name, 'ok' => $ok, 'n' => $n]);
        if ($ok && Notice::tell($b->user, $text, route('kits.show', $b->kit, false), "sedia-{$b->batch}")) {
            Alerts::readyKit($b->user, $b->kit, $ok, $n, "sedia-{$b->batch}");
        }

        return true;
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
