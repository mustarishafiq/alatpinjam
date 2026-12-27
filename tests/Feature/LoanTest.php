<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Loan;
use App\Models\Notice;
use App\Support\ToolDesk;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LoanTest extends TestCase
{
    public function test_ambil_dan_pulang(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(3), 'location_id' => $c->site->id, 'lat' => 3.05, 'lng' => 101.7, 'purpose' => 'Pasang pintu'])->assertSessionHasNoErrors();
        $this->in($c->team);
        $h = $c->hammer->fresh();
        $this->assertSame($c->ali->id, $h->openLoan->user_id);
        $this->assertSame($c->site->id, $h->location_id);
        $this->assertEquals(3.05, $h->lat);
        $this->assertSame('dipinjam', $h->state());
        $this->actingAs($c->ali)->get("/tools/{$h->id}")->assertOk()->assertSee('Ada pada kau')->assertSee('Pasang pintu');
        $this->actingAs($c->ali)->post("/tools/{$h->id}/return")->assertSessionHasNoErrors();
        $this->in($c->team);
        $h->refresh();
        $this->assertNull($h->openLoan()->first());
        $this->assertSame($c->stor->id, $h->location_id);
        $this->assertNull($h->lat);
        $this->assertSame(['taken', 'returned'], Activity::orderBy('id')->pluck('type')->all());
    }

    public function test_dua_orang_tak_boleh_ambil_alat_sama(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)]);
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)])->assertSessionHasErrors('alat');
        $this->in($c->team);
        $this->assertSame(1, Loan::count());
        // Walaupun semakan dilangkau, pangkalan data sendiri menolak pinjaman kedua.
        $this->expectException(UniqueConstraintViolationException::class);
        Loan::create(['item_id' => $c->hammer->id, 'open_key' => $c->hammer->id, 'user_id' => $c->abu->id, 'taken_at' => now(), 'due_on' => today()]);
    }

    public function test_hanya_peminjam_atau_admin_boleh_pulangkan(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)]);
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/return")->assertForbidden();
        $this->actingAs($c->admin)->post("/tools/{$c->hammer->id}/return")->assertSessionHasNoErrors();
        $this->in($c->team);
        $this->assertSame($c->admin->id, Activity::latest('id')->first()->by_user_id);
    }

    public function test_ahli_biasa_tak_boleh_ambil_atas_nama_orang_lain(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1), 'user_id' => $c->abu->id]);
        $this->in($c->team);
        $this->assertSame($c->ali->id, Loan::first()->user_id);
        $this->actingAs($c->admin)->post("/tools/{$c->hammer->id}/take-over", ['due' => $this->day(1), 'user_id' => $c->abu->id])->assertSessionHasNoErrors();
        $this->in($c->team);
        $this->assertSame($c->abu->id, $c->hammer->fresh()->openLoan->user_id);
        $this->assertSame(1, Loan::whereNotNull('returned_at')->count());
        $this->assertTrue(Notice::where('user_id', $c->ali->id)->exists());
    }

    public function test_alat_rosak_tak_boleh_dipinjam(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)]);
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/return", ['condition' => 'rosak', 'note' => 'Pemegang retak'])->assertSessionHasNoErrors();
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)])->assertSessionHasErrors('alat');
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/fixed")->assertForbidden();
        $this->actingAs($c->admin)->post("/tools/{$c->hammer->id}/fixed")->assertSessionHasNoErrors();
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)])->assertSessionHasNoErrors();
    }

    public function test_tempahan_tak_boleh_bertindih(): void
    {
        $c = $this->company();
        $u = "/tools/{$c->hammer->id}/book";
        $this->actingAs($c->ali)->post($u, ['from' => $this->day(2), 'to' => $this->day(3)])->assertSessionHasNoErrors();
        $this->actingAs($c->abu)->post($u, ['from' => $this->day(3), 'to' => $this->day(5)])->assertSessionHasErrors('alat');
        $this->actingAs($c->abu)->post($u, ['from' => $this->day(4), 'to' => $this->day(5)])->assertSessionHasNoErrors();
        // Pinjaman yang masuk ke hari orang lain ditolak, yang pulang awal dibenarkan.
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(2)])->assertSessionHasErrors('alat');
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)])->assertSessionHasNoErrors();
        $this->in($c->team);
        $b = Booking::where('user_id', $c->ali->id)->first();
        $this->actingAs($c->abu)->delete("/bookings/{$b->id}")->assertForbidden();
        $this->actingAs($c->ali)->delete("/bookings/{$b->id}")->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $b->fresh()->status);
    }

    public function test_ambil_alat_yang_ditempah_sendiri(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/book", ['from' => $this->day(0), 'to' => $this->day(2)]);
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(2)])->assertSessionHasNoErrors();
        $this->in($c->team);
        $this->assertSame('taken', Booking::first()->status);
    }

    public function test_alat_lewat_tak_boleh_ditempah(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)]);
        $this->travel(4)->days();
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/book", ['from' => $this->day(2), 'to' => $this->day(3)])->assertSessionHasErrors('alat');
        $this->actingAs($c->abu)->get('/bookings')->assertOk()->assertSee('Lewat, belum pulang');
        $this->actingAs($c->abu)->get('/tools?status=late')->assertSee('Hammer')->assertSee('Lewat 3 hari');
    }

    public function test_laman_utama_dan_senarai_bergambar(): void
    {
        $c = $this->company();
        $gen = Item::create(['code' => 'GEN-1', 'name' => 'Genset', 'home_id' => $c->stor->id, 'location_id' => $c->stor->id]);
        $this->actingAs($c->ali)->get('/')->assertOk()->assertSee('Semua alat ada')->assertDontSee('papan-lewat', false);
        $this->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)]);
        $this->actingAs($c->abu)->post("/tools/{$gen->id}/borrow", ['due' => $this->day(2)]);
        $this->get('/')->assertSee('2 alat keluar, tiada yang lewat')->assertSee('Tengah dipinjam');
        $this->travel(4)->days();
        // yang paling lama lewat di atas; milik sendiri dapat butang pulang
        $this->actingAs($c->abu)->get('/')->assertSee('2 alat keluar, 2 lewat')->assertSee('Ali masih pegang Hammer')->assertSee('Lewat 3 hari');
        $this->actingAs($c->ali)->get('/')->assertSee('Hammer masih ada pada kau')->assertDontSee('papan-aku', false);

        $this->get('/tools?status=late')->assertOk()->assertSee('alat-kad s-lewat', false)->assertViewHas('counts', fn ($n) => $n['late'] === 2 && $n[''] === 2 && $n['available'] === 0);
        $this->get('/tools?view=list&status=late')->assertDontSee('alat-kad', false)->assertSee('Lewat 3 hari');
        $this->get('/tools')->assertDontSee('alat-kad', false);
        $this->get('/tools?view=cards')->assertSee('alat-kad', false);
        $this->get('/tools?status[]=late')->assertOk();
    }

    public function test_giliran_dapat_notis_bila_dipulangkan(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)]);
        $this->actingAs($c->abu)->post("/tools/{$c->hammer->id}/queue");
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/return");
        $this->assertStringContainsString('dah boleh diambil', Notice::where('user_id', $c->abu->id)->first()->text);
    }

    public function test_peringatan_harian_sekali_sahaja(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(0)]);
        $this->travel(2)->days();
        $this->artisan('alat:ingatkan')->assertSuccessful();
        $this->artisan('alat:ingatkan')->assertSuccessful();
        $this->assertSame(1, Notice::where('user_id', $c->ali->id)->count());
        $this->assertSame(1, Notice::where('user_id', $c->admin->id)->count());
        $this->assertSame(0, Notice::where('user_id', $c->abu->id)->count());
    }

    public function test_tarikh_pulang_tak_boleh_lepas(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(-1)])->assertSessionHasErrors('due');
        $this->expectException(ValidationException::class);
        app(ToolDesk::class)->lend($c->hammer, $c->ali, today()->subDay());
    }

    public function test_alat_disimpan_hilang_dari_senarai(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->put("/tools/{$c->hammer->id}", ['name' => 'Hammer', 'retire' => 1])->assertSessionHasNoErrors();
        $this->in($c->team);
        $this->assertSame('simpan', Item::with('openLoan')->first()->state());
        $this->actingAs($c->ali)->get('/tools')->assertDontSee('HMR-001');
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)])->assertSessionHasErrors('alat');
    }
}
