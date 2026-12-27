<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Kit;
use App\Models\Loan;
use App\Models\Notice;
use Tests\TestCase;

class KitTest extends TestCase
{
    /** Set dengan tiga alat: hammer, drill, genset (ada meter). */
    private function kit($c): Kit
    {
        $this->in($c->team);
        $c->drill = Item::create(['code' => 'DRL-1', 'name' => 'Drill', 'location_id' => $c->stor->id, 'home_id' => $c->stor->id]);
        $c->gen = Item::create(['code' => 'GEN-1', 'name' => 'Genset', 'location_id' => $c->stor->id, 'home_id' => $c->stor->id, 'meter' => 100]);
        $this->actingAs($c->admin)->post('/kits', ['name' => 'Set wiring', 'items' => [$c->hammer->id, $c->drill->id, $c->gen->id]])->assertSessionHasNoErrors()->assertRedirect();

        return Kit::where('name', 'Set wiring')->sole();
    }

    private function take($c, Kit $k, $who, array $items, array $d = [])
    {
        return $this->actingAs($who)->post("/kits/{$k->id}/borrow", $d + ['items' => $items, 'due' => $this->day(2), 'location_id' => $c->site->id]);
    }

    public function test_ambil_dan_pulang_satu_set(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $all = [$c->hammer->id, $c->drill->id, $c->gen->id];
        $this->actingAs($c->ali)->get('/kits')->assertOk()->assertSee('Lengkap, 3 alat');
        $this->get('/scan?q='.urlencode($k->url()))->assertRedirect("/kits/{$k->id}");
        $this->get("/kits/{$k->id}")->assertOk()->assertSee('Ambil semua')->assertDontSee('QR set');
        $this->take($c, $k, $c->ali, $all)->assertSessionHasNoErrors()->assertSessionHas('ok', '3 alat dah ada pada kau. Pulangkan '.tarikh(today()->addDays(2)).'.');
        $this->assertSame(3, Loan::where('kit_id', $k->id)->where('user_id', $c->ali->id)->whereNull('returned_at')->count());
        $this->assertSame('ambil Set wiring (3 alat) ke Site A', Activity::stories()->sole()->says());
        $this->get('/activity')->assertOk()->assertSee('Set wiring (3 alat)');
        $this->get('/')->assertOk();
        $this->get("/people/{$c->ali->id}")->assertOk()->assertSee('Set wiring (3 alat)');
        $this->get("/tools/{$c->gen->id}")->assertSee('ambil Genset bersama Set wiring');
        $this->get("/kits/{$k->id}")->assertSee('Kau pegang 3 alat')->assertDontSee('data-open="ambil"', false);

        // Drill tertinggal, hammer rosak.
        $this->post("/kits/{$k->id}/return", ['holder' => $c->ali->id, 'items' => [$c->hammer->id, $c->gen->id], 'broken' => [$c->hammer->id, $c->drill->id], 'meter' => [$c->gen->id => 120]])
            ->assertSessionHasNoErrors()->assertSessionHas('ok', '2 alat dah dipulangkan. 1 lagi masih pada kau.');
        $this->assertSame(['dibaiki', 'dipinjam', 'ada'], array_map(fn ($i) => $i->fresh()->state(), [$c->hammer, $c->drill, $c->gen]));
        $this->assertSame([120, $c->stor->id], [(int) $c->gen->fresh()->meter, $c->gen->fresh()->location_id]);
        $this->assertSame('pulangkan Set wiring (2 alat) ke Stor A', Activity::stories()->where('type', 'returned')->sole()->says());
        $this->get("/kits/{$k->id}")->assertSee('1 daripada 3 alat ada')->assertSee('Kau pegang 1 alat');
    }

    public function test_semua_atau_tiada(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $this->actingAs($c->ali)->post("/tools/{$c->gen->id}/book", ['from' => $this->day(1), 'to' => $this->day(1)])->assertSessionHasNoErrors();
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
        $this->actingAs($c->abu)->post("/kits/{$k->id}/return", $back)->assertForbidden();
        // Hammer diambil alih, jadi ia bukan lagi sebahagian daripada set Ali.
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/take-over", ['due' => $this->day(1)])->assertSessionHasNoErrors();
        $this->actingAs($c->admin)->post("/kits/{$k->id}/return", $back)->assertSessionHasNoErrors()->assertSessionHas('ok', '1 alat dah dipulangkan.');
        $this->assertSame(['dipinjam', 'ada', 'dipinjam'], array_map(fn ($i) => $i->fresh()->state(), [$c->hammer, $c->drill, $c->gen]));
        $this->post("/kits/{$k->id}/return", $back)->assertSessionHasErrors('alat');
    }

    public function test_urus_set(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $ids = [$c->hammer->id, $c->drill->id];
        $this->get('/kits/new')->assertOk();
        $this->post('/kits', ['name' => 'Set wiring', 'items' => $ids])->assertSessionHasErrors('name');
        $this->post('/kits', ['name' => 'Satu', 'items' => [$c->hammer->id]])->assertSessionHasErrors('items');
        // Alat yang disimpan hilang daripada set, dan kembali bila dipakai semula walaupun set dah disunting.
        $c->gen->update(['status' => 'retired']);
        $this->get("/kits/{$k->id}")->assertSee('Lengkap, 2 alat')->assertDontSee('GEN-1');
        $this->put("/kits/{$k->id}", ['name' => 'Set letrik', 'items' => $ids])->assertSessionHasNoErrors();
        $c->gen->update(['status' => 'ready']);
        $this->assertSame(3, $k->fresh()->items()->count());
        $this->get("/kits/{$k->id}/edit")->assertOk()->assertSee('Set letrik');
        $this->get("/kits/{$k->id}/label")->assertOk()->assertSee('Set letrik');
        $this->get("/tools/{$c->hammer->id}")->assertSee('Dalam set');
        $this->take($c, $k, $c->ali, $ids);
        $this->actingAs($c->admin)->delete("/kits/{$k->id}")->assertRedirect('/kits');
        $this->assertSame(2, Loan::open()->whereNull('kit_id')->count());
        $this->get('/activity')->assertSee('Set letrik (2 alat)');
    }

    public function test_syarikat_lain_dan_ahli(): void
    {
        $a = $this->company();
        $b = $this->company('B');
        $k = $this->kit($b);
        $mine = $this->kit($a);
        $this->actingAs($a->admin)->get("/kits/{$k->id}")->assertNotFound();
        $this->book($a, $k, $a->admin, [$b->hammer->id], 1, 2)->assertNotFound();
        $this->book($a, $mine, $a->admin, [$b->hammer->id], 1, 2)->assertSessionHasErrors('alat');
        $this->take($a, $k, $a->admin, [$b->hammer->id])->assertNotFound();
        $this->take($a, $mine, $a->admin, [$b->hammer->id])->assertSessionHasErrors('alat');
        $this->put("/kits/{$mine->id}", ['name' => 'X', 'items' => [$a->hammer->id, $b->hammer->id]])->assertSessionHasNoErrors();
        $this->assertSame([$a->hammer->id], $mine->fresh()->items()->pluck('items.id')->all());
        $this->get('/scan?q='.$k->tag)->assertOk()->assertSee('Tak jumpa');
        foreach (['/kits/new', "/kits/{$mine->id}/edit", "/kits/{$mine->id}/label"] as $u) {
            $this->actingAs($a->ali)->get($u)->assertForbidden();
        }
        $this->actingAs($a->ali)->delete("/kits/{$mine->id}")->assertForbidden();
    }

    private function book($c, Kit $k, $who, array $items, int $from, int $to, array $d = [])
    {
        return $this->actingAs($who)->post("/kits/{$k->id}/book", $d + ['items' => $items, 'from' => $this->day($from), 'to' => $this->day($to), 'location_id' => $c->site->id]);
    }

    public function test_tempah_satu_set(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $all = [$c->hammer->id, $c->drill->id, $c->gen->id];
        $this->book($c, $k, $c->ali, $all, 3, 5)->assertSessionHasNoErrors()->assertSessionHas('ok', 'Set wiring dah ditempah, 3 alat.');
        $this->assertSame([3, 1], [Booking::where('kit_id', $k->id)->count(), Booking::distinct()->count('batch')]);
        $this->get("/kits/{$k->id}")->assertOk()->assertSee('id="bookings"', false)->assertSee('Batalkan tempahan');
        $this->get("/tools/{$c->gen->id}")->assertSee(tarikh(today()->addDays(5)).', Set wiring');
        $this->get('/bookings')->assertOk()->assertSee('Tempah set')->assertSee('data-kit="Set wiring"', false);

        // Bertembung: semua sebab disebut, dan tiada yang disimpan.
        $this->actingAs($c->abu)->get("/kits/{$k->id}")->assertDontSee('Batalkan tempahan')->assertSee('Ali tempah');
        $this->book($c, $k, $c->abu, $all, 5, 6)->assertSessionHasErrors('alat');
        $this->assertCount(3, session('errors')->get('alat'));
        $this->post("/tools/{$c->gen->id}/book", ['from' => $this->day(8), 'to' => $this->day(8)])->assertSessionHasNoErrors();
        $this->book($c, $k, $c->admin, $all, 7, 9, ['user_id' => $c->abu->id])->assertSessionHasErrors('alat');
        $this->assertSame(4, Booking::count());
        $this->take($c, $k, $c->abu, [$c->hammer->id], ['due' => $this->day(4)])->assertSessionHasErrors('alat');
        foreach ([[[], 1, 2], [$all, 2, 1], [$all, 1, 70], [$all, -1, 1]] as [$i, $f, $t]) {
            $this->book($c, $k, $c->abu, $i, $f, $t)->assertSessionHasErrors();
        }

        // Batal satu alat, kemudian baki set. Orang lain tak boleh.
        $one = Booking::where('kit_id', $k->id)->where('item_id', $c->gen->id)->sole();
        $this->actingAs($c->abu)->delete("/bookings/{$one->id}", ['all' => 1])->assertForbidden();
        $this->actingAs($c->ali)->delete("/bookings/{$one->id}")->assertSessionHasNoErrors();
        $this->assertSame(2, $k->bookings()->count());
        $this->delete('/bookings/'.$k->bookings()->first()->id, ['all' => 1]);
        $this->assertSame([0, 1], [$k->bookings()->count(), Booking::where('status', 'active')->count()]);
    }

    public function test_ambil_set_yang_ditempah(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $two = [$c->hammer->id, $c->drill->id];
        $this->book($c, $k, $c->ali, $two, 0, 4)->assertSessionHasNoErrors();
        $h = $this->get("/kits/{$k->id}")->getContent();
        $panel = substr($h, strpos($h, 'id="borrow"'), strpos($h, 'id="book"') - strpos($h, 'id="borrow"'));
        $this->assertSame(2, preg_match_all('/data-ada\s+checked/', $panel));
        $this->assertStringContainsString('value="'.$this->day(4).'"', $panel);
        $this->assertMatchesRegularExpression('/value="'.$c->site->id.'"\s+selected/', $panel);
        $this->take($c, $k, $c->ali, $two, ['due' => $this->day(4)])->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::where('status', 'taken')->count());
        $this->assertSame(0, $k->bookings()->count());
        // Set dipadam: tempahan kekal sebagai tempahan alat biasa.
        $this->book($c, $k, $c->abu, $two, 6, 7)->assertSessionHasNoErrors();
        $this->actingAs($c->admin)->delete("/kits/{$k->id}");
        $this->get('/bookings')->assertOk();
        $this->get("/tools/{$c->hammer->id}")->assertOk()->assertSee('Abu');
        $this->assertSame(2, Booking::where('status', 'active')->whereNull('kit_id')->count());
    }

    public function test_satu_notis_bila_set_sedia(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $all = [$c->hammer->id, $c->drill->id, $c->gen->id];
        $this->take($c, $k, $c->ali, $all, ['due' => $this->day(0)])->assertSessionHasNoErrors();
        $this->book($c, $k, $c->abu, $all, 1, 2)->assertSessionHasNoErrors();
        $n = fn () => Notice::where('user_id', $c->abu->id)->pluck('text')->all();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/return", []);
        $this->post("/tools/{$c->drill->id}/return", []);
        $this->assertSame([], $n());
        // Alat terakhir balik dalam keadaan rosak: penempah masih perlu tahu.
        $this->post("/tools/{$c->gen->id}/return", ['condition' => 'rosak']);
        $this->assertSame(['Set wiring yang kau tempah dah ada 2 daripada 3 alat'], $n());
        $this->actingAs($c->admin)->post("/tools/{$c->gen->id}/fixed");
        $this->assertCount(1, $n());

        // Dipulangkan sebagai satu set.
        $this->actingAs($c->abu)->delete('/bookings/'.$k->bookings()->first()->id, ['all' => 1]);
        $this->take($c, $k, $c->ali, $all, ['due' => $this->day(0)]);
        $this->book($c, $k, $c->abu, $all, 1, 2);
        $this->actingAs($c->ali)->post("/kits/{$k->id}/return", ['holder' => $c->ali->id, 'items' => $all])->assertSessionHasNoErrors();
        $this->assertSame('Set wiring yang kau tempah dah sedia', $n()[1]);
        $this->assertCount(2, $n());
    }

    public function test_set_di_kaunter(): void
    {
        $c = $this->company();
        $k = $this->kit($c);
        $c->ali->update(['pin' => '4321']);
        $all = [$c->hammer->id, $c->drill->id, $c->gen->id];
        $this->book($c, $k, $c->abu, [$c->gen->id], 2, 3)->assertSessionHasNoErrors();
        auth()->logout();
        $u = "/kiosk/{$c->stor->kiosk_token}";
        $page = "$u?q={$k->tag}";
        $go = fn (string $do, array $d) => $this->from($page)->post("$u/kits/$do", $d + ['kit' => $k->id]);
        $this->get($u)->assertOk()->assertSee('Scan, atau pilih alat atau set')->assertSee('Set wiring');
        $this->get("$u?q=".urlencode($k->url()))->assertOk()->assertSee('Siapa ambil?')->assertSee('Abu tempah')->assertDontSee('4321');

        $d = ['user' => $c->ali->id, 'days' => 1, 'location_id' => $c->site->id, 'pin' => '4321'];
        $go('borrow', ['items' => $all, 'pin' => ''] + $d)->assertRedirect($page)->assertSessionHasErrors('pin');
        $go('borrow', ['items' => []] + $d)->assertSessionHasErrors('alat');
        $go('borrow', ['items' => $all, 'days' => 3] + $d)->assertSessionHasErrors('alat');
        $this->in($c->team);
        $this->assertSame(0, Loan::count());
        $go('borrow', ['items' => $all] + $d)->assertSessionHasNoErrors()->assertRedirect($u);
        $this->get($u)->assertSee('Ali dah ambil Set wiring')->assertSee('3 alat.');
        $this->in($c->team);
        $this->assertSame(3, Loan::where('kit_id', $k->id)->where('user_id', $c->ali->id)->count());

        // Semua pada seorang: terus ke pemulangan. Drill tertinggal, hammer rosak.
        $this->get($page)->assertOk()->assertSee('Apa yang dah balik?')->assertSee('Ada pada Ali');
        $go('return', ['holder' => $c->ali->id, 'items' => []])->assertSessionHasErrors('alat');
        $go('return', ['holder' => $c->abu->id, 'items' => $all])->assertSessionHasErrors('alat');
        $go('return', ['holder' => $c->ali->id, 'items' => [$c->hammer->id, $c->gen->id], 'broken' => [$c->hammer->id, $c->drill->id], 'meter' => [$c->gen->id => 130]])->assertSessionHasNoErrors()->assertRedirect($u);
        $this->get($u)->assertSee('Set wiring, 2 alat dah dipulangkan')->assertSee('Letak alat yang rosak di tempat baiki. 1 alat masih pada Ali.');
        $this->in($c->team);
        $this->assertSame(['dibaiki', 'dipinjam', 'ada'], array_map(fn ($i) => $i->fresh()->state(), [$c->hammer, $c->drill, $c->gen]));
        $this->assertSame([130, $c->stor->id], [(int) $c->gen->fresh()->meter, $c->gen->fresh()->location_id]);

        // Sebahagian keluar: tanya dahulu.
        $this->get($page)->assertSee('Nak buat apa?')->assertSee('Pulangkan alat Ali');
        $this->get("$page&do=borrow")->assertSee('Siapa ambil?');
        $this->get("$page&holder={$c->ali->id}")->assertSee('Apa yang dah balik?');
        $go('return', ['holder' => $c->ali->id, 'items' => [$c->drill->id]])->assertSessionHasNoErrors();
        $this->get($u)->assertSee('Terima kasih.');
    }

    public function test_kaunter_syarikat_lain_tak_nampak_set(): void
    {
        $a = $this->company();
        $b = $this->company('B');
        $k = $this->kit($b);
        auth()->logout();
        $u = "/kiosk/{$a->stor->kiosk_token}";
        $this->get($u)->assertOk()->assertDontSee('Set wiring');
        $this->get("$u?q={$k->tag}")->assertSee('Tak jumpa');
        $this->post("$u/kits/borrow", ['kit' => $k->id, 'items' => [$b->hammer->id], 'user' => $a->ali->id, 'days' => 1])->assertNotFound();
        $this->post("$u/kits/return", ['kit' => $k->id, 'holder' => $b->ali->id, 'items' => [$b->hammer->id]])->assertNotFound();
        // Stor yang tak simpan apa-apa alat set tak menunjukkan set itu.
        $this->in($b->team);
        $b->site->update(['kiosk_token' => str_repeat('s', 40)]);
        $this->get('/kiosk/'.str_repeat('s', 40))->assertOk()->assertDontSee('Set wiring');
    }
}
