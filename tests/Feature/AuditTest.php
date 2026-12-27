<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Audit;
use App\Models\Item;
use App\Models\Notice;
use App\Models\Wait;
use Tests\TestCase;

class AuditTest extends TestCase
{
    private function item($c, string $code, array $d = []): Item
    {
        $this->in($c->team);

        return Item::create($d + ['code' => $code, 'name' => "Alat $code", 'location_id' => $c->stor->id, 'home_id' => $c->stor->id]);
    }

    private function begin($c): Audit
    {
        $this->actingAs($c->admin)->post('/audit', ['location_id' => $c->stor->id])->assertRedirect();

        return Audit::withoutGlobalScope('team')->latest('id')->first();
    }

    private function mark($c, Audit $a, array $d)
    {
        return $this->actingAs($c->admin)->postJson("/audit/{$a->id}/count", $d);
    }

    public function test_audit_penuh(): void
    {
        $c = $this->company();
        $gone = $this->item($c, 'A-1', ['price' => 45.5]);
        $keep = $this->item($c, 'A-2');
        $this->item($c, 'A-3', ['status' => 'retired']);
        $away = $this->item($c, 'B-1', ['location_id' => $c->site->id]);
        $lent = $this->item($c, 'B-2');
        $this->actingAs($c->ali)->post("/tools/{$lent->id}/borrow", ['due' => $this->day(1), 'location_id' => $c->site->id])->assertSessionHasNoErrors();
        $a = $this->begin($c);
        $this->assertTrue($this->begin($c)->is($a));
        $this->assertSame(3, $a->rows()->count());

        $this->mark($c, $a, ['q' => $c->tag->url()])->assertOk()->assertJson(['list' => 'found', 'found' => 1, 'extra' => 0]);
        $this->mark($c, $a, ['q' => 'hmr-001'])->assertOk()->assertJson(['text' => 'Hammer HMR-001 dah dikira', 'found' => 1]);
        $this->mark($c, $a, ['q' => 'B-1'])->assertJson(['list' => 'extra', 'extra' => 1]);
        $this->mark($c, $a, ['q' => 'B-2'])->assertJson(['list' => 'extra', 'extra' => 2]);
        $this->mark($c, $a, ['q' => 'TAKADA'])->assertStatus(422)->assertJson(['message' => 'Kod "TAKADA" tak ada dalam sistem.']);
        $this->mark($c, $a, ['item' => $keep->id])->assertJson(['found' => 2]);
        $this->mark($c, $a, ['item' => $keep->id, 'here' => 0])->assertJson(['list' => 'todo', 'found' => 1]);
        $this->actingAs($c->admin)->get("/audit/{$a->id}")->assertOk()->assertSee('A-1')->assertDontSee('A-3');
        $this->actingAs($c->admin)->get("/audit/{$a->id}/review")->assertOk()->assertSee('Rekod kata ada pada Ali')->assertSee('Tukar lokasi 1 alat');
        $this->assertNull($gone->fresh()->lost_at);

        $this->actingAs($c->admin)->post("/audit/{$a->id}/finish", ['lost' => [$gone->id, $c->hammer->id], 'fix' => 1])->assertSessionHasNoErrors();
        $this->assertSame(['hilang', 'ada', 'ada', 'dipinjam'], array_map(fn ($i) => $i->fresh()->state(), [$gone, $keep, $c->hammer, $lent]));
        $this->assertSame([$c->stor->id, $c->site->id], [$away->fresh()->location_id, $lent->fresh()->location_id]);
        $this->actingAs($c->admin)->get("/audit/{$a->id}")->assertOk()->assertSee('RM45.50')->assertSee('Masih hilang')->assertSee('Tak ditanda hilang');
        $this->mark($c, $a, ['q' => 'A-2'])->assertStatus(422)->assertJson(['message' => 'Audit ni dah ditamatkan.']);
        $this->actingAs($c->admin)->delete("/audit/{$a->id}")->assertForbidden();
        $this->actingAs($c->admin)->get('/audit')->assertOk()->assertSee('2 tak dijumpai');
    }

    public function test_alat_hilang_tak_boleh_dipinjam_sampai_dijumpai(): void
    {
        $c = $this->company();
        $h = $c->hammer;
        $h->update(['lost_at' => now(), 'status' => 'repair']);
        $this->actingAs($c->ali)->get("/tools/{$h->id}")->assertOk()->assertSee('Tak dijumpai')->assertSee('Dah jumpa');
        $this->actingAs($c->ali)->get('/tools?status=lost')->assertSee('HMR-001');
        $this->actingAs($c->ali)->post("/tools/{$h->id}/location", ['location_id' => $c->site->id])->assertSessionHasNoErrors();
        $this->assertSame('dibaiki', $h->fresh()->state());
        $h->refresh()->update(['lost_at' => now(), 'status' => 'ready']);
        Wait::create(['item_id' => $h->id, 'user_id' => $c->abu->id]);
        $this->actingAs($c->ali)->post("/tools/{$h->id}/borrow", ['due' => $this->day(1)])->assertSessionHasErrors('alat');
        $this->actingAs($c->ali)->post("/tools/{$h->id}/book", ['from' => $this->day(1), 'to' => $this->day(1)])->assertSessionHasErrors('alat');
        $this->actingAs($c->ali)->get('/tools?status=available')->assertDontSee('HMR-001');
        $this->get('/kiosk/'.$c->stor->kiosk_token.'?q=HMR-001')->assertOk()->assertSee('ditanda hilang');
        // Dijumpai semula dalam audit seterusnya, dan yang menunggu diberitahu.
        $h->refresh()->update(['location_id' => $c->stor->id]);
        $a = $this->begin($c);
        $this->mark($c, $a, ['q' => 'HMR-001'])->assertOk();
        $this->actingAs($c->admin)->post("/audit/{$a->id}/finish")->assertSessionHasNoErrors();
        $this->assertSame('ada', $h->fresh()->state());
        $this->assertTrue(Activity::where('type', 'refound')->exists());
        $this->assertTrue(Notice::where('user_id', $c->abu->id)->where('text', 'Hammer dah boleh diambil')->exists());
    }

    public function test_diambil_semasa_audit_tak_dikira_hilang(): void
    {
        $c = $this->company();
        $a = $this->begin($c);
        $this->travel(5)->minutes();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1), 'location_id' => $c->stor->id]);
        $this->actingAs($c->admin)->post("/audit/{$a->id}/finish", ['lost' => [$c->hammer->id]]);
        $this->assertSame('moved', $a->rows()->sole()->result);
        $this->assertNull($c->hammer->fresh()->lost_at);
    }

    public function test_batal_dan_tempat_dipadam(): void
    {
        $c = $this->company();
        $a = $this->begin($c);
        $this->actingAs($c->admin)->delete("/audit/{$a->id}")->assertRedirect('/audit');
        $this->assertSame(0, Audit::count());
        $this->actingAs($c->admin)->post('/audit', ['location_id' => $c->site->id]);
        $b = Audit::sole();
        $this->actingAs($c->admin)->post("/audit/{$b->id}/finish");
        $this->actingAs($c->admin)->delete("/places/{$c->site->id}")->assertSessionHasNoErrors();
        $this->actingAs($c->admin)->get("/audit/{$b->id}")->assertOk()->assertSee('Site A');
        $this->actingAs($c->admin)->get('/audit')->assertOk();
    }

    public function test_syarikat_lain_dan_ahli(): void
    {
        $a = $this->company();
        $b = $this->company('B');
        $x = $this->begin($b);
        $this->actingAs($a->admin)->get("/audit/{$x->id}")->assertNotFound();
        $this->mark($a, $x, ['q' => 'HMR-001'])->assertNotFound();
        $this->actingAs($a->admin)->post('/audit', ['location_id' => $b->stor->id])->assertNotFound();
        $y = $this->begin($a);
        $this->mark($a, $y, ['item' => $b->hammer->id])->assertNotFound();
        $this->mark($a, $y, ['q' => $b->tag->url()])->assertStatus(422);
        $this->actingAs($a->ali)->get('/audit')->assertForbidden();
        $this->actingAs($a->ali)->postJson("/audit/{$y->id}/count", ['q' => 'HMR-001'])->assertForbidden();
    }
}
