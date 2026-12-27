<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Item;
use App\Models\Loan;
use App\Models\ServiceLog;
use App\Support\ItemImport;
use App\Support\Monthly;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyTest extends TestCase
{
    private function loan($c, $who, string $taken, string $due, ?string $back): void
    {
        Loan::create(['item_id' => $c->hammer->id, 'user_id' => $who->id, 'taken_at' => $taken, 'due_on' => $due, 'returned_at' => $back, 'open_key' => $back ? null : $c->hammer->id]);
    }

    public function test_siapa_lewat_dan_peratus(): void
    {
        $c = $this->company();
        $this->travelTo('2027-03-20 10:00');
        $this->loan($c, $c->ali, '2027-02-20 09:00', '2027-03-01', '2027-03-01 23:30'); // hari yang sama, ikut masa
        $this->loan($c, $c->ali, '2027-03-02 09:00', '2027-03-04', '2027-03-06 08:00'); // 2 hari
        $this->loan($c, $c->abu, '2027-03-07 09:00', '2027-03-31', '2027-03-08 08:00'); // awal
        $this->loan($c, $c->abu, '2027-03-09 09:00', '2027-03-15', null); // 5 hari, belum pulang
        $m = new Monthly(today());
        $this->assertSame(['loans' => 3, 'due' => 4, 'late' => 2, 'ontime' => 50, 'cost' => 0.0, 'broken' => 0], $m->totals());
        $this->assertSame([['Abu', 1, 2, 5, 1], ['Ali', 1, 2, 2, 0]], $m->people()->map(fn ($p) => [$p->user->name, $p->late, $p->due, $p->worst, $p->open])->all());
        $this->assertSame(1, (new Monthly(Carbon::parse('2027-02-01')))->totals()['loans']);
        $this->actingAs($c->admin)->get('/reports/monthly')->assertOk()->assertSee('Mac 2027')->assertSee('50%')->assertSee('Belum pulang, lewat 5 hari');
        // Belum sampai tarikh pulang, jadi belum dikira.
        $this->travelTo('2027-03-10 10:00');
        $this->assertSame(3, (new Monthly(today()))->totals()['due']);
    }

    public function test_kos_dan_cadangan_ganti(): void
    {
        $c = $this->company();
        $this->travelTo('2027-03-20 10:00');
        $make = fn ($code, $price) => Item::create(['code' => $code, 'name' => $code, 'price' => $price]);
        $log = fn ($i, $rm, $on) => ServiceLog::create(['item_id' => $i->id, 'user_id' => $c->admin->id, 'work' => 'x', 'done_on' => $on, 'cost' => $rm]);
        $half = $make('A', 100);
        $log($half, 30, '2027-03-31');
        $log($half, 20, '2026-04-01');
        $under = $make('B', 100);
        $log($under, 49, '2027-03-01');
        $log($under, 500, '2026-03-31'); // lebih 12 bulan
        $log($make('C', null), 900, '2027-02-28'); // tiada harga
        $weak = $make('D', null);
        foreach (range(1, 3) as $_) {
            Activity::create(['item_id' => $weak->id, 'user_id' => $c->ali->id, 'type' => 'broken']);
        }
        $m = new Monthly(today());
        $this->assertSame(['A', 'D'], $m->replace()->pluck('item.code')->all());
        $this->assertSame([['B', 49.0], ['A', 30.0]], $m->costs()->map(fn ($r) => [$r->item->code, $r->cost])->all());
        $this->assertSame([79.0, 3], [$m->totals()['cost'], $m->totals()['broken']]);
        $this->actingAs($c->admin)->get('/reports/monthly')->assertOk()->assertSee('50% daripada harga')->assertSee('rosak 3 kali');
    }

    public function test_syarikat_lain_dan_ahli(): void
    {
        $a = $this->company();
        $b = $this->company('B');
        ServiceLog::create(['item_id' => $b->hammer->id, 'user_id' => $b->admin->id, 'work' => 'x', 'done_on' => today(), 'cost' => 777]);
        $this->actingAs($a->admin)->get('/reports/monthly')->assertOk()->assertDontSee('777');
        $this->actingAs($b->admin)->get('/reports/monthly')->assertSee('RM777');
        foreach (['2099-01', '2026-13', 'x', '2020-05'] as $q) {
            $this->actingAs($a->admin)->get("/reports/monthly?month=$q")->assertOk();
        }
        $this->actingAs($a->admin)->get('/reports/monthly?month[]=1')->assertOk();
        $this->actingAs($a->ali)->get('/reports/monthly')->assertForbidden();
    }

    public function test_harga_beli(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->put("/tools/{$c->hammer->id}", ['name' => 'Hammer', 'price' => '28.90'])->assertSessionHasNoErrors();
        $this->actingAs($c->admin)->get("/tools/{$c->hammer->id}")->assertSee('RM28.90');
        $this->actingAs($c->ali)->get("/tools/{$c->hammer->id}")->assertDontSee('28.90');
        $rows = ItemImport::map([1 => ['Item', 'Qty', 'Harga (RM)'], 2 => ['Drill', '2', 'RM 1,250.50'], 3 => ['Pahat', '1', 'murah'], 4 => ['Playar', '1', '']])['rows'];
        $this->assertCount(1, ItemImport::plan($rows)['bad']);
        ItemImport::save($rows);
        $this->assertSame(['1250.50', '1250.50'], Item::where('name', 'Drill')->pluck('price')->map(fn ($p) => number_format($p, 2, '.', ''))->all());
        $this->assertNull(Item::where('name', 'Playar')->sole()->price);
    }
}
