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
        $this->actingAs($b->ali)->post("/tools/{$b->hammer->id}/borrow", ['due' => $this->day(1)]);
        $this->in($b->team);
        $act = Activity::first()->id;
        $a = $this->company('A');
        $as = $this->actingAs($a->admin);
        foreach (["/tools/{$b->hammer->id}", "/tools/{$b->hammer->id}/edit", "/people/{$b->ali->id}"] as $u) {
            $as->get($u)->assertNotFound();
        }
        $as->post("/tools/{$b->hammer->id}/return")->assertNotFound();
        $as->post("/activity/$act/comments", ['body' => 'hai'])->assertNotFound();
        $as->put("/people/{$b->ali->id}", ['name' => 'x', 'role' => 'staff'])->assertNotFound();
        $as->put("/places/{$b->stor->id}", ['name' => 'x', 'kind' => 'stor'])->assertNotFound();
        $as->post("/tools/{$a->hammer->id}/borrow", ['due' => $this->day(1), 'location_id' => $b->site->id])->assertNotFound();
        $as->post("/tools/{$a->hammer->id}/borrow", ['due' => $this->day(1), 'user_id' => $b->ali->id])->assertNotFound();
        $as->post('/tags/pair', ['value' => 'X1', 'item_id' => $b->hammer->id])->assertNotFound();
        $as->get("/scan?q={$b->tag->value}")->assertOk()->assertSee('Tak jumpa');
        foreach (['/', '/map', '/bookings', '/activity', '/people', '/reports', '/places', '/tools'] as $u) {
            $as->get($u)->assertOk()->assertDontSee('Stor B')->assertDontSee('Site B')->assertDontSee("/orang/{$b->ali->id}\"", false);
        }
        $this->assertStringNotContainsString('Ali', $as->get('/reports/loans.csv')->streamedContent());
        $this->in($b->team);
        $this->assertSame(1, Loan::open()->count());
    }

    public function test_gambar_syarikat_lain_tertutup(): void
    {
        Storage::fake('local');
        $b = $this->company('B');
        $this->actingAs($b->admin)->put("/people/{$b->ali->id}", ['name' => 'Ali', 'role' => 'staff', 'active' => 1, 'photo' => UploadedFile::fake()->image('a.jpg', 900, 900)])->assertSessionHasNoErrors();
        $photo = $b->ali->fresh()->photo;
        $this->assertStringEndsWith('.webp', $photo);
        $this->actingAs($b->abu)->get("/photos/$photo")->assertOk()->assertHeader('content-type', 'image/webp');
        $a = $this->company('A');
        $this->actingAs($a->admin)->get("/photos/$photo")->assertNotFound();
        $this->get("/kiosk/{$a->stor->kiosk_token}/photos/$photo")->assertNotFound();
        $this->actingAs($a->admin)->get('/photos/../../../.env')->assertNotFound();
        $this->actingAs($a->admin)->put("/people/{$a->ali->id}", ['name' => 'Ali', 'role' => 'staff', 'active' => 1, 'photo' => UploadedFile::fake()->create('x.jpg', 5, 'image/jpeg')])->assertSessionHasErrors('photo');
    }

    #[DataProvider('adminPages')]
    public function test_halaman_admin_ditutup_untuk_ahli(string $verb, string $url): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->call($verb, str_replace(['{i}', '{u}', '{l}'], [$c->hammer->id, $c->abu->id, $c->stor->id], $url))->assertForbidden();
    }

    public static function adminPages(): array
    {
        return array_map(fn ($x) => explode(' ', $x), ['GET /tools/new', 'POST /tools', 'GET /tools/{i}/edit', 'PUT /tools/{i}', 'POST /tools/{i}/tag', 'POST /tags/pair', 'GET /labels', 'POST /people', 'PUT /people/{u}', 'POST /people/{u}/invite', 'GET /places', 'POST /places', 'DELETE /places/{l}', 'POST /places/{l}/kiosk', 'GET /reports', 'GET /reports/loans.csv']);
    }

    public function test_tetamu_perlu_masuk(): void
    {
        $c = $this->company();
        foreach (['/', '/tools', "/tools/{$c->hammer->id}", "/t/{$c->tag->value}"] as $u) {
            $this->get($u)->assertRedirect('/login');
        }
        // Scan dulu, masuk kemudian: terus sampai ke alat.
        $this->get("/t/{$c->tag->value}");
        $this->post('/login', ['email' => 'ALI.a@contoh.test', 'password' => 'rahsia123'])->assertRedirect("/t/{$c->tag->value}");
        $this->followingRedirects()->get("/t/{$c->tag->value}")->assertSee('HMR-001');
    }

    public function test_akaun_ditutup_terus_terkeluar(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->get('/')->assertOk();
        $c->ali->update(['active' => false]);
        $this->actingAs($c->ali->fresh())->get('/')->assertRedirect('/login');
        $this->post('/login', ['email' => $c->ali->email, 'password' => 'rahsia123'])->assertSessionHasErrors('email');
    }

    public function test_daftar_dan_had_cubaan(): void
    {
        $this->post('/register', ['team' => 'Kedai Ujian', 'name' => 'Ana', 'email' => 'Ana@Contoh.test', 'password' => 'rahsia123'])->assertRedirect('/');
        $this->assertTrue(User::first()->isAdmin());
        $this->get('/')->assertOk()->assertSee('Mula di sini');
        $this->post('/logout')->assertRedirect('/login');
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'ana@contoh.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'ana@contoh.test', 'password' => 'rahsia123'])->assertStatus(429);
    }

    public function test_jemputan_sekali_guna(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->post('/people', ['name' => 'Kamal'])->assertSessionHasNoErrors();
        $k = User::where('name', 'Kamal')->first();
        $this->assertSame($c->team->id, $k->team_id);
        $link = $this->actingAs($c->admin)->post("/people/{$k->id}/invite")->getSession()->get('invite');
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
        $this->post('/forgot-password', ['email' => $c->ali->email])->assertSessionHas('ok');
        $this->post('/forgot-password', ['email' => 'tiada@contoh.test'])->assertSessionHas('ok');
        Notification::assertSentTo($c->ali, ResetPassword::class, function ($n) use ($c) {
            $this->assertStringContainsString('Tukar kata laluan', (string) $n->toMail($c->ali)->render());
            $this->post('/password', ['token' => $n->token, 'email' => $c->ali->email, 'password' => 'barubaru1'])->assertRedirect('/login');

            return true;
        });
        $this->post('/login', ['email' => $c->ali->email, 'password' => 'barubaru1'])->assertRedirect('/');
    }

    public function test_admin_tak_boleh_buang_akses_sendiri(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->put("/people/{$c->admin->id}", ['name' => 'Bos', 'role' => 'staff', 'active' => 1])->assertSessionHasErrors('role');
        $this->assertTrue($c->admin->fresh()->isAdmin());
        $this->actingAs($c->ali)->put('/account', ['name' => 'Ali B', 'role' => 'admin', 'team' => 'Hah'])->assertSessionHasNoErrors();
        $this->assertFalse($c->ali->fresh()->isAdmin());
        $this->assertSame('Syarikat A', $c->team->fresh()->name);
    }

    public function test_semua_halaman_terbuka(): void
    {
        $c = $this->company();
        $this->actingAs($c->ali)->post("/tools/{$c->hammer->id}/borrow", ['due' => $this->day(1)]);
        foreach (['/', '/map', '/bookings', '/activity', '/notices', '/scan', '/tools', "/tools/{$c->hammer->id}", '/people', "/people/{$c->ali->id}", '/account'] as $u) {
            $this->actingAs($c->ali)->get($u)->assertOk();
            $this->actingAs($c->admin)->get($u)->assertOk();
        }
        foreach (["/tools/{$c->hammer->id}/edit", '/tools/new', '/places', '/reports', '/labels'] as $u) {
            $this->actingAs($c->admin)->get($u)->assertOk();
        }
        $this->get('/tak-ada')->assertNotFound()->assertSee('Tak jumpa');
    }
}
