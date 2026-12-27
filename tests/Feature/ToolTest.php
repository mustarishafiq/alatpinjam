<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Loan;
use App\Models\Tag;
use Tests\TestCase;

class ToolTest extends TestCase
{
    public function test_tambah_beberapa_unit_dapat_kod_sendiri(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->post('/alat', ['name' => 'Drill', 'icon' => 'drill', 'count' => 3, 'home_id' => $c->stor->id])->assertSessionHasNoErrors();
        $this->in($c->team);
        $d = Item::where('name', 'Drill')->with('tags')->get();
        $this->assertCount(3, $d->pluck('code')->unique());
        $this->assertTrue($d->every(fn ($i) => $i->tags->count() === 1 && $i->location_id === $c->stor->id));
        $this->actingAs($c->admin)->post('/alat', ['name' => 'Lain', 'code' => 'hmr-001'])->assertSessionHasErrors('code');
        $this->actingAs($c->admin)->post('/alat', ['name' => 'Tanpa jumlah'])->assertSessionHasNoErrors();
        // Kod yang sama boleh dipakai syarikat lain.
        $b = $this->company('B');
        $this->assertSame('HMR-001', $b->hammer->code);
    }

    public function test_cari_ikut_kod_tag_dan_barkod(): void
    {
        $c = $this->company();
        $to = "/alat/{$c->hammer->id}";
        foreach (['hmr-001', $c->tag->value, $c->tag->url()] as $q) {
            $this->actingAs($c->ali)->get('/scan?q='.urlencode($q))->assertRedirect($to);
        }
        $this->actingAs($c->admin)->post('/tag/pasang', ['value' => '9556001234567', 'item_id' => $c->hammer->id])->assertSessionHasNoErrors();
        $this->actingAs($c->ali)->get('/scan?q=9556001234567')->assertRedirect($to);
        $this->actingAs($c->admin)->post('/tag/pasang', ['value' => '9556001234567', 'item_id' => $c->hammer->id])->assertSessionHasErrors('alat');
        // Barkod kilang yang sama dalam syarikat lain tak berlanggar.
        $b = $this->company('B');
        $this->actingAs($b->admin)->post('/tag/pasang', ['value' => '9556001234567', 'item_id' => $b->hammer->id])->assertSessionHasNoErrors();
    }

    public function test_ganti_tag_matikan_yang_lama(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->post("/alat/{$c->hammer->id}/tag");
        $this->actingAs($c->ali)->get("/scan?q={$c->tag->value}")->assertOk()->assertSee('Tak jumpa');
        $this->in($c->team);
        $this->assertSame(1, Tag::count());
        $this->actingAs($c->ali)->get('/scan?q=HMR-001')->assertRedirect();
    }

    public function test_carian_ikut_nama_peminjam_dan_tempat(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/alat/{$c->hammer->id}/ambil", ['due' => $this->day(1), 'location_id' => $c->site->id]);
        $this->actingAs($c->abu)->get('/alat?cari=ali')->assertSee('HMR-001');
        $this->actingAs($c->abu)->get('/alat?cari=hammer')->assertSee('HMR-001');
        $this->actingAs($c->abu)->get('/alat?cari=100%25')->assertDontSee('HMR-001');
    }

    public function test_csv_tak_jalankan_formula(): void
    {
        $c = $this->company();
        $c->hammer->update(['name' => '=HYPERLINK("x")']);
        $this->actingAs($c->ali)->post("/alat/{$c->hammer->id}/ambil", ['due' => $this->day(1)]);
        $csv = $this->actingAs($c->admin)->get('/laporan/pinjaman.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_teks_pengguna_tak_jadi_html(): void
    {
        $c = $this->company();
        $c->ali->update(['name' => '<script>x()</script>']);
        $c->site->update(['name' => '<img src=x onerror=x()>', 'lat' => 3, 'lng' => 101]);
        $this->actingAs($c->ali->fresh())->post("/alat/{$c->hammer->id}/ambil", ['due' => $this->day(1), 'location_id' => $c->site->id]);
        foreach (['/', '/peta', '/aktiviti', '/tempah', "/alat/{$c->hammer->id}"] as $u) {
            $this->actingAs($c->admin)->get($u)->assertOk()->assertDontSee('<script>x()', false)->assertDontSee('<img src=x', false);
        }
    }

    public function test_kaunter(): void
    {
        $c = $this->company();
        $k = "/kaunter/{$c->stor->kiosk_token}";
        $this->get('/kaunter/'.str_repeat('z', 40))->assertNotFound();
        $this->get($k)->assertOk()->assertSee('HMR-001');
        $this->get("$k?q=HMR-001")->assertOk()->assertSee('Siapa ambil?')->assertDontSee('0123456789')->assertDontSee('@contoh.test');
        $this->post("$k/ambil", ['item' => $c->hammer->id, 'user' => $c->ali->id, 'days' => 3, 'location_id' => $c->site->id])->assertRedirect($k);
        $this->get($k)->assertSee('Ali dah ambil Hammer');
        $this->in($c->team);
        $this->assertSame($this->day(3), Loan::first()->due_on->toDateString());
        $this->get("$k?q=HMR-001")->assertSee('Ada pada Ali');
        $this->post("$k/pulang", ['item' => $c->hammer->id, 'condition' => 'baik'])->assertRedirect($k);
        $this->in($c->team);
        $this->assertSame($c->stor->id, $c->hammer->fresh()->location_id);
        $b = $this->company('B');
        $this->post("$k/ambil", ['item' => $b->hammer->id, 'user' => $c->ali->id, 'days' => 1])->assertNotFound();
        $this->post("$k/ambil", ['item' => $c->hammer->id, 'user' => $b->ali->id, 'days' => 1])->assertNotFound();
        $this->actingAs($c->admin)->post("/tempat/{$c->stor->id}/kaunter");
        $this->get($k)->assertNotFound();
    }

    public function test_pin_kaunter_dan_had_cubaan(): void
    {
        $c = $this->company();
        $c->ali->update(['pin' => '4321']);
        $this->assertNotSame('4321', $c->ali->fresh()->pin);
        $k = "/kaunter/{$c->stor->kiosk_token}/ambil";
        $d = ['item' => $c->hammer->id, 'user' => $c->ali->id, 'days' => 1];
        $this->post($k, $d)->assertSessionHasErrors('pin');
        for ($i = 0; $i < 4; $i++) {
            $this->post($k, $d + ['pin' => '0000'])->assertSessionHasErrors('pin');
        }
        $this->post($k, $d + ['pin' => '4321'])->assertSessionHasErrors('pin');
        $this->travel(6)->minutes();
        $this->post($k, $d + ['pin' => '4321'])->assertSessionHasNoErrors();
        $this->in($c->team);
        $this->assertSame(1, Loan::count());
    }

    public function test_tempat_berisi_tak_boleh_dipadam(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->delete("/tempat/{$c->stor->id}")->assertSessionHasErrors('alat');
        $this->actingAs($c->admin)->delete("/tempat/{$c->site->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($c->site);
    }
}
