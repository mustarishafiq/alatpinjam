<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Item;
use App\Models\Kit;
use App\Models\Loan;
use Tests\TestCase;

class KitTest extends TestCase
{
    /** Set dengan tiga alat: hammer, drill, genset (ada meter). */
    private function kit($c): Kit
    {
        $this->in($c->team);
        $c->drill = Item::create(['code' => 'DRL-1', 'name' => 'Drill', 'location_id' => $c->stor->id, 'home_id' => $c->stor->id]);
        $c->gen = Item::create(['code' => 'GEN-1', 'name' => 'Genset', 'location_id' => $c->stor->id, 'home_id' => $c->stor->id, 'meter' => 100]);
        $this->actingAs($c->admin)->post('/set', ['name' => 'Set wiring', 'items' => [$c->hammer->id, $c->drill->id, $c->gen->id]])->assertSessionHasNoErrors()->assertRedirect();

        return Kit::where('name', 'Set wiring')->sole();
    }

    private function take($c, Kit $k, $who, array $items, array $d = [])
    {
        return $this->actingAs($who)->post("/set/{$k->id}/ambil", $d + ['items' => $items, 'due' => $this->day(2), 'location_id' => $c->site->id]);
    }

    public function test_ambil_dan_pulang_satu_set(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $all = [$c->hammer->id, $c->drill->id, $c->gen->id];
        $this->actingAs($c->ali)->get('/set')->assertOk()->assertSee('Lengkap, 3 alat');
        $this->get('/scan?q='.urlencode($k->url()))->assertRedirect("/set/{$k->id}");
        $this->get("/set/{$k->id}")->assertOk()->assertSee('Ambil semua')->assertDontSee('QR set');
        $this->take($c, $k, $c->ali, $all)->assertSessionHasNoErrors()->assertSessionHas('ok', '3 alat dah ada pada kau. Pulangkan '.tarikh(today()->addDays(2)).'.');
        $this->assertSame(3, Loan::where('kit_id', $k->id)->where('user_id', $c->ali->id)->whereNull('returned_at')->count());
        $this->assertSame('ambil Set wiring (3 alat) ke Site A', Activity::stories()->sole()->says());
        $this->get('/aktiviti')->assertOk()->assertSee('Set wiring (3 alat)');
        $this->get('/')->assertOk();
        $this->get("/orang/{$c->ali->id}")->assertOk()->assertSee('Set wiring (3 alat)');
        $this->get("/alat/{$c->gen->id}")->assertSee('ambil Genset bersama Set wiring');
        $this->get("/set/{$k->id}")->assertSee('Kau pegang 3 alat')->assertDontSee('data-open="ambil"', false);

        // Drill tertinggal, hammer rosak.
        $this->post("/set/{$k->id}/pulang", ['holder' => $c->ali->id, 'items' => [$c->hammer->id, $c->gen->id], 'broken' => [$c->hammer->id, $c->drill->id], 'meter' => [$c->gen->id => 120]])
            ->assertSessionHasNoErrors()->assertSessionHas('ok', '2 alat dah dipulangkan. 1 lagi masih pada kau.');
        $this->assertSame(['dibaiki', 'dipinjam', 'ada'], array_map(fn ($i) => $i->fresh()->state(), [$c->hammer, $c->drill, $c->gen]));
        $this->assertSame([120, $c->stor->id], [(int) $c->gen->fresh()->meter, $c->gen->fresh()->location_id]);
        $this->assertSame('pulangkan Set wiring (2 alat) ke Stor A', Activity::stories()->where('type', 'returned')->sole()->says());
        $this->get("/set/{$k->id}")->assertSee('1 daripada 3 alat ada')->assertSee('Kau pegang 1 alat');
    }

    public function test_semua_atau_tiada(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $this->actingAs($c->ali)->post("/alat/{$c->gen->id}/tempah", ['from' => $this->day(1), 'to' => $this->day(1)])->assertSessionHasNoErrors();
        $r = $this->take($c, $k, $c->abu, [$c->hammer->id, $c->gen->id])->assertSessionHasErrors('alat');
        $this->assertStringStartsWith('Genset GEN-1: Ali dah tempah mulai', session('errors')->first());
        $this->assertSame(0, Loan::count());
        $this->assertSame(0, Activity::count());
        $this->take($c, $k, $c->abu, [$c->hammer->id])->assertSessionHasNoErrors();
        $this->assertSame('ambil Hammer ke Site A', Activity::stories()->sole()->says());
        $this->take($c, $k, $c->ali, [$c->hammer->id, $c->drill->id])->assertSessionHasErrors('alat');
        $this->take($c, $k, $c->ali, [])->assertSessionHasErrors('alat');
        $this->assertSame(1, Loan::count());
    }

    public function test_siapa_boleh_pulangkan(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $this->take($c, $k, $c->admin, [$c->hammer->id, $c->drill->id], ['user_id' => $c->ali->id])->assertSessionHasNoErrors();
        $this->take($c, $k, $c->abu, [$c->gen->id])->assertSessionHasNoErrors();
        $back = ['holder' => $c->ali->id, 'items' => [$c->hammer->id, $c->drill->id, $c->gen->id]];
        $this->actingAs($c->abu)->post("/set/{$k->id}/pulang", $back)->assertForbidden();
        // Hammer diambil alih, jadi ia bukan lagi sebahagian daripada set Ali.
        $this->actingAs($c->abu)->post("/alat/{$c->hammer->id}/ambil-alih", ['due' => $this->day(1)])->assertSessionHasNoErrors();
        $this->actingAs($c->admin)->post("/set/{$k->id}/pulang", $back)->assertSessionHasNoErrors()->assertSessionHas('ok', '1 alat dah dipulangkan.');
        $this->assertSame(['dipinjam', 'ada', 'dipinjam'], array_map(fn ($i) => $i->fresh()->state(), [$c->hammer, $c->drill, $c->gen]));
        $this->post("/set/{$k->id}/pulang", $back)->assertSessionHasErrors('alat');
    }

    public function test_urus_set(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $ids = [$c->hammer->id, $c->drill->id];
        $this->get('/set/baru')->assertOk();
        $this->post('/set', ['name' => 'Set wiring', 'items' => $ids])->assertSessionHasErrors('name');
        $this->post('/set', ['name' => 'Satu', 'items' => [$c->hammer->id]])->assertSessionHasErrors('items');
        // Alat yang disimpan hilang daripada set, dan kembali bila dipakai semula walaupun set dah disunting.
        $c->gen->update(['status' => 'retired']);
        $this->get("/set/{$k->id}")->assertSee('Lengkap, 2 alat')->assertDontSee('GEN-1');
        $this->put("/set/{$k->id}", ['name' => 'Set letrik', 'items' => $ids])->assertSessionHasNoErrors();
        $c->gen->update(['status' => 'ready']);
        $this->assertSame(3, $k->fresh()->items()->count());
        $this->get("/set/{$k->id}/ubah")->assertOk()->assertSee('Set letrik');
        $this->get("/set/{$k->id}/label")->assertOk()->assertSee('Set letrik');
        $this->get("/alat/{$c->hammer->id}")->assertSee('Dalam set');
        $this->take($c, $k, $c->ali, $ids);
        $this->actingAs($c->admin)->delete("/set/{$k->id}")->assertRedirect('/set');
        $this->assertSame(2, Loan::open()->whereNull('kit_id')->count());
        $this->get('/aktiviti')->assertSee('Set letrik (2 alat)');
    }

    public function test_syarikat_lain_dan_ahli(): void
    {
        $a = $this->company();
        $b = $this->company('B');
        $k = $this->kit($b);
        $mine = $this->kit($a);
        $this->actingAs($a->admin)->get("/set/{$k->id}")->assertNotFound();
        $this->take($a, $k, $a->admin, [$b->hammer->id])->assertNotFound();
        $this->take($a, $mine, $a->admin, [$b->hammer->id])->assertSessionHasErrors('alat');
        $this->put("/set/{$mine->id}", ['name' => 'X', 'items' => [$a->hammer->id, $b->hammer->id]])->assertSessionHasNoErrors();
        $this->assertSame([$a->hammer->id], $mine->fresh()->items()->pluck('items.id')->all());
        $this->get('/scan?q='.$k->tag)->assertOk()->assertSee('Tak jumpa');
        foreach (['/set/baru', "/set/{$mine->id}/ubah", "/set/{$mine->id}/label"] as $u) {
            $this->actingAs($a->ali)->get($u)->assertForbidden();
        }
        $this->actingAs($a->ali)->delete("/set/{$mine->id}")->assertForbidden();
    }
}
