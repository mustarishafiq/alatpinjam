<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_syarikat_lain_tak_nampak_dan_tak_boleh_ubah(): void
    {
        $b = $this->company('B');
        $this->actingAs($b->ali)->post("/alat/{$b->hammer->id}/ambil", ['due' => $this->day(1)]);
        $this->in($b->team);
        $act = Activity::first()->id;
        $a = $this->company('A');
        $as = $this->actingAs($a->admin);
        foreach (["/alat/{$b->hammer->id}", "/alat/{$b->hammer->id}/ubah", "/orang/{$b->ali->id}"] as $u) {
            $as->get($u)->assertNotFound();
        }
        $as->post("/alat/{$b->hammer->id}/pulang")->assertNotFound();
        $as->post("/aktiviti/$act/komen", ['body' => 'hai'])->assertNotFound();
        $as->put("/orang/{$b->ali->id}", ['name' => 'x', 'role' => 'staff'])->assertNotFound();
        $as->put("/tempat/{$b->stor->id}", ['name' => 'x', 'kind' => 'stor'])->assertNotFound();
        $as->post("/alat/{$a->hammer->id}/ambil", ['due' => $this->day(1), 'location_id' => $b->site->id])->assertNotFound();
        $as->post("/alat/{$a->hammer->id}/ambil", ['due' => $this->day(1), 'user_id' => $b->ali->id])->assertNotFound();
        $as->post('/tag/pasang', ['value' => 'X1', 'item_id' => $b->hammer->id])->assertNotFound();
        $as->get("/scan?q={$b->tag->value}")->assertOk()->assertSee('Tak jumpa');
        foreach (['/', '/peta', '/tempah', '/aktiviti', '/orang', '/laporan', '/tempat', '/alat'] as $u) {
            $as->get($u)->assertOk()->assertDontSee('Stor B')->assertDontSee('Site B')->assertDontSee("/orang/{$b->ali->id}\"", false);
        }
        $this->assertStringNotContainsString('Ali', $as->get('/laporan/pinjaman.csv')->streamedContent());
        $this->in($b->team);
        $this->assertSame(1, Loan::open()->count());
    }

    public function test_gambar_syarikat_lain_tertutup(): void
    {
        Storage::fake('local');
        $b = $this->company('B');
        $this->actingAs($b->admin)->put("/orang/{$b->ali->id}", ['name' => 'Ali', 'role' => 'staff', 'active' => 1, 'photo' => UploadedFile::fake()->image('a.jpg', 900, 900)])->assertSessionHasNoErrors();
        $photo = $b->ali->fresh()->photo;
        $this->assertStringEndsWith('.webp', $photo);
        $this->actingAs($b->abu)->get("/gambar/$photo")->assertOk()->assertHeader('content-type', 'image/webp');
        $a = $this->company('A');
        $this->actingAs($a->admin)->get("/gambar/$photo")->assertNotFound();
        $this->get("/kaunter/{$a->stor->kiosk_token}/gambar/$photo")->assertNotFound();
        $this->actingAs($a->admin)->get('/gambar/../../../.env')->assertNotFound();
        $this->actingAs($a->admin)->put("/orang/{$a->ali->id}", ['name' => 'Ali', 'role' => 'staff', 'active' => 1, 'photo' => UploadedFile::fake()->create('x.jpg', 5, 'image/jpeg')])->assertSessionHasErrors('photo');
    }

    #[DataProvider('adminPages')]
    public function test_halaman_admin_ditutup_untuk_ahli(string $verb, string $url): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->call($verb, str_replace(['{i}', '{u}', '{l}'], [$c->hammer->id, $c->abu->id, $c->stor->id], $url))->assertForbidden();
    }

    public static function adminPages(): array
    {
        return array_map(fn ($x) => explode(' ', $x), ['GET /alat/baru', 'POST /alat', 'GET /alat/{i}/ubah', 'PUT /alat/{i}', 'POST /alat/{i}/tag', 'POST /tag/pasang', 'GET /label', 'POST /orang', 'PUT /orang/{u}', 'POST /orang/{u}/jemput', 'GET /tempat', 'POST /tempat', 'DELETE /tempat/{l}', 'POST /tempat/{l}/kaunter', 'GET /laporan', 'GET /laporan/pinjaman.csv']);
    }

    public function test_tetamu_perlu_masuk(): void
    {
        $c = $this->company();
        foreach (['/', '/alat', "/alat/{$c->hammer->id}", "/t/{$c->tag->value}"] as $u) {
            $this->get($u)->assertRedirect('/masuk');
        }
        // Scan dulu, masuk kemudian: terus sampai ke alat.
        $this->get("/t/{$c->tag->value}");
        $this->post('/masuk', ['email' => 'ALI.a@contoh.test', 'password' => 'rahsia123'])->assertRedirect("/t/{$c->tag->value}");
        $this->followingRedirects()->get("/t/{$c->tag->value}")->assertSee('HMR-001');
    }

    public function test_akaun_ditutup_terus_terkeluar(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->get('/')->assertOk();
        $c->ali->update(['active' => false]);
        $this->actingAs($c->ali->fresh())->get('/')->assertRedirect('/masuk');
        $this->post('/masuk', ['email' => $c->ali->email, 'password' => 'rahsia123'])->assertSessionHasErrors('email');
    }

    public function test_daftar_dan_had_cubaan(): void
    {
        $this->post('/daftar', ['team' => 'Kedai Ujian', 'name' => 'Ana', 'email' => 'Ana@Contoh.test', 'password' => 'rahsia123'])->assertRedirect('/');
        $this->assertTrue(User::first()->isAdmin());
        $this->get('/')->assertOk()->assertSee('Mula di sini');
        $this->post('/keluar')->assertRedirect('/masuk');
        for ($i = 0; $i < 6; $i++) {
            $this->post('/masuk', ['email' => 'ana@contoh.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/masuk', ['email' => 'ana@contoh.test', 'password' => 'rahsia123'])->assertStatus(429);
    }

    public function test_jemputan_sekali_guna(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->post('/orang', ['name' => 'Kamal'])->assertSessionHasNoErrors();
        $k = User::where('name', 'Kamal')->first();
        $this->assertSame($c->team->id, $k->team_id);
        $link = $this->actingAs($c->admin)->post("/orang/{$k->id}/jemput")->getSession()->get('invite');
        $this->get($link)->assertOk()->assertSee('Hai Kamal');
        $this->post($link, ['email' => $c->ali->email, 'password' => 'rahsia123'])->assertSessionHasErrors('email');
        $this->post($link, ['email' => 'kamal@contoh.test', 'password' => 'rahsia123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($k);
        $this->get('/')->assertOk()->assertSee('Hai Kamal');
        $this->get($link)->assertNotFound();
    }

    public function test_tukar_kata_laluan_melalui_emel(): void
    {
        Notification::fake();
        $c = $this->company();
        $this->post('/lupa', ['email' => $c->ali->email])->assertSessionHas('ok');
        $this->post('/lupa', ['email' => 'tiada@contoh.test'])->assertSessionHas('ok');
        Notification::assertSentTo($c->ali, ResetPassword::class, function ($n) use ($c) {
            $this->assertStringContainsString('Tukar kata laluan', (string) $n->toMail($c->ali)->render());
            $this->post('/kata-laluan', ['token' => $n->token, 'email' => $c->ali->email, 'password' => 'barubaru1'])->assertRedirect('/masuk');

            return true;
        });
        $this->post('/masuk', ['email' => $c->ali->email, 'password' => 'barubaru1'])->assertRedirect('/');
    }

    public function test_admin_tak_boleh_buang_akses_sendiri(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->put("/orang/{$c->admin->id}", ['name' => 'Bos', 'role' => 'staff', 'active' => 1])->assertSessionHasErrors('role');
        $this->assertTrue($c->admin->fresh()->isAdmin());
        $this->actingAs($c->ali)->put('/akaun', ['name' => 'Ali B', 'role' => 'admin', 'team' => 'Hah'])->assertSessionHasNoErrors();
        $this->assertFalse($c->ali->fresh()->isAdmin());
        $this->assertSame('Syarikat A', $c->team->fresh()->name);
    }

    public function test_semua_halaman_terbuka(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/alat/{$c->hammer->id}/ambil", ['due' => $this->day(1)]);
        foreach (['/', '/peta', '/tempah', '/aktiviti', '/notis', '/scan', '/alat', "/alat/{$c->hammer->id}", '/orang', "/orang/{$c->ali->id}", '/akaun'] as $u) {
            $this->actingAs($c->ali)->get($u)->assertOk();
            $this->actingAs($c->admin)->get($u)->assertOk();
        }
        foreach (["/alat/{$c->hammer->id}/ubah", '/alat/baru', '/tempat', '/laporan', '/label'] as $u) {
            $this->actingAs($c->admin)->get($u)->assertOk();
        }
        $this->get('/tak-ada')->assertNotFound()->assertSee('Tak jumpa');
    }
}
