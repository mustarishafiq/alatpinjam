<?php

namespace Tests\Feature;

use App\Mail\AlertMail;
use App\Models\Loan;
use App\Models\Outbox;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AlertTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array', 'services.whatsapp' => ['token' => 'uji', 'phone_id' => '555', 'account_id' => '777', 'app_secret' => 'rahsia', 'verify_token' => 'sahkan', 'version' => 'v26.0', 'prefix' => 'alatpinjam_', 'lang' => 'ms']]);
        Http::preventStrayRequests();
    }

    private function meta(string $id = 'wamid.1'): void
    {
        Http::fake(['graph.facebook.com/*' => Http::sequence()->push(['messages' => [['id' => $id, 'message_status' => 'accepted']]])->whenEmpty(Http::response(['messages' => [['id' => $id.'x']]]))]);
    }

    private function borrow(object $c, int $due, ?User $u = null): Loan
    {
        $u ??= $c->ali;
        $this->in($c->team);
        $i = $c->hammer->openLoan()->exists() ? $c->hammer->replicate()->fill(['code' => 'X-'.uniqid()]) : $c->hammer;
        $i->save();

        return Loan::create(['item_id' => $i->id, 'open_key' => $i->id, 'user_id' => $u->id, 'taken_at' => now()->subDays(40), 'due_on' => today()->addDays($due)]);
    }

    private function hook(array $value)
    {
        $body = json_encode(['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => $value + ['metadata' => ['phone_number_id' => '555']]]]]]]);

        return $this->call('POST', '/webhook/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'rahsia')], $body);
    }

    private function box()
    {
        return Outbox::withoutGlobalScope('team');
    }

    public function test_satu_mesej_seorang_melalui_whatsapp_dan_emel(): void
    {
        Mail::fake();
        $this->meta();
        $c = $this->company();
        $c->ali->update(['wa_on' => true]);
        $this->borrow($c, 1);
        $this->borrow($c, -2);
        $this->artisan('alat:ingatkan')->assertSuccessful();
        $this->artisan('alat:ingatkan')->assertSuccessful();
        // Ali: WhatsApp dan e-mel. 2 hari lewat bukan hari ringkasan admin.
        $this->assertSame(['mail', 'wa'], $this->box()->orderBy('channel')->pluck('channel')->all());
        $this->artisan('alat:hantar')->expectsOutput('2 messages sent.');
        $this->artisan('alat:hantar')->expectsOutput('0 messages sent.');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://graph.facebook.com/v26.0/555/messages' && $r->hasHeader('Authorization', 'Bearer uji')
            && $r['to'] === '60123456789' && $r['template']['name'] === 'alatpinjam_pulang' && $r['template']['language']['code'] === 'ms'
            && $r['template']['components'][0]['parameters'][0]['text'] === 'Ali' && str_contains($r['template']['components'][0]['parameters'][2]['text'], 'Lewat 2 hari'));
        Mail::assertSent(AlertMail::class, fn ($m) => $m->hasTo('ali.a@contoh.test') && $m->d['subject'] === '2 alat perlu dipulangkan');
        $this->assertSame('wamid.1', $this->box()->where('channel', 'wa')->sole()->external_id);
    }

    public function test_jadual_dan_ringkasan_admin(): void
    {
        $c = $this->company();
        foreach ([1 => 1, 0 => 1, -1 => 2, -2 => 0, -3 => 2, -5 => 0, -7 => 2, -8 => 0, -14 => 2] as $due => $n) {
            Outbox::withoutGlobalScope('team')->delete();
            Loan::withoutGlobalScope('team')->delete();
            $this->borrow($c, $due);
            $this->artisan('alat:ingatkan');
            $this->assertSame($n, $this->box()->count(), "hari $due");
        }
        $m = $this->box()->where('kind', 'lewat')->sole();
        $this->assertSame($c->admin->id, $m->user_id);
        $this->assertStringContainsString('pada Ali', $m->data['rows'][0][0]);
    }

    public function test_tak_hantar_tanpa_izin_atau_tetapan(): void
    {
        $c = $this->company();
        $c->ali->update(['mail_on' => false]);
        $this->borrow($c, 0);
        $this->artisan('alat:ingatkan');
        $this->assertSame(0, $this->box()->count());
        config(['mail.default' => 'log', 'services.whatsapp.token' => null]);
        $c->ali->update(['mail_on' => true, 'wa_on' => true]);
        $this->artisan('alat:ingatkan');
        $this->assertSame(0, $this->box()->count());
    }

    public function test_tekan_ingatkan_terus_hantar(): void
    {
        $this->meta();
        $c = $this->company();
        $c->ali->update(['wa_on' => true, 'mail_on' => false]);
        $this->borrow($c, 2);
        $this->actingAs($c->admin)->post("/alat/{$c->hammer->id}/ingatkan")->assertSessionHas('ok', 'Notis dah dihantar kepada Ali, dan dihantar juga melalui WhatsApp.');
        $this->assertSame('sent', $this->box()->sole()->status);
        $this->actingAs($c->admin)->post("/alat/{$c->hammer->id}/ingatkan");
        Http::assertSentCount(1);
    }

    public function test_yang_menunggu_diberitahu_bila_alat_pulang(): void
    {
        Mail::fake();
        $c = $this->company();
        $this->borrow($c, 2);
        $this->actingAs($c->abu)->post("/alat/{$c->hammer->id}/nak");
        $this->actingAs($c->ali)->post("/alat/{$c->hammer->id}/pulang", ['location_id' => $c->stor->id])->assertSessionHasNoErrors();
        Mail::assertSent(AlertMail::class, fn ($m) => $m->hasTo('abu.a@contoh.test') && $m->d['subject'] === 'Hammer dah boleh diambil');
    }

    public function test_cuba_lagi_hanya_bila_selamat(): void
    {
        $c = $this->company();
        $c->ali->update(['wa_on' => true, 'mail_on' => false]);
        foreach ([
            [Http::response(['error' => ['code' => 130429, 'message' => 'x']], 429), 'queued'],
            [Http::response(['error' => ['code' => 190, 'message' => 'x']], 401), 'failed'],
            [Http::response(['error' => ['code' => 132001, 'message' => 'x']], 404), 'failed'],
            [fn () => throw new ConnectionException('cURL error 28: timed out'), 'failed'],
            [fn () => throw new ConnectionException('cURL error 7: refused'), 'queued'],
        ] as [$res, $want]) {
            $this->box()->delete();
            Http::swap(new Factory);
            Http::fake(['*' => $res]);
            $this->borrow($c, 0);
            $this->artisan('alat:ingatkan');
            $this->artisan('alat:hantar');
            $m = $this->box()->sole();
            $this->assertSame($want, $m->status, (string) $m->error);
            $this->assertNotEmpty($m->error);
        }
        // Belum tiba masanya, jadi tak dihantar. Lepas 1 minit baru cuba semula.
        Http::swap(new Factory);
        $this->meta();
        $this->artisan('alat:hantar')->expectsOutput('0 messages sent.');
        $this->travel(2)->minutes();
        $this->artisan('alat:hantar')->expectsOutput('1 messages sent.');
    }

    public function test_webhook_status_dan_tandatangan(): void
    {
        $this->meta();
        $c = $this->company();
        $c->ali->update(['wa_on' => true, 'mail_on' => false]);
        $this->borrow($c, 0);
        $this->artisan('alat:ingatkan');
        $this->artisan('alat:hantar');
        $s = fn ($st, $x = []) => $this->hook(['statuses' => [['id' => 'wamid.1', 'status' => $st] + $x]])->assertOk();
        $s('read');
        $s('delivered');
        $this->assertSame('read', $this->box()->sole()->status);
        $this->box()->update(['status' => 'sent']);
        $s('failed', ['errors' => [['code' => 131026, 'title' => 'Undeliverable']]]);
        $this->assertStringContainsString('131026', $this->box()->sole()->error);
        // Status tiba sebelum nombor rujukan disimpan.
        $this->box()->update(['status' => 'sending', 'external_id' => null]);
        $this->hook(['statuses' => [['id' => 'wamid.lain', 'status' => 'delivered', 'biz_opaque_callback_data' => 'ap-'.$this->box()->value('id')]]]);
        $this->assertSame('delivered', $this->box()->sole()->status);

        $this->postJson('/webhook/whatsapp', ['entry' => []], ['X-Hub-Signature-256' => 'sha256=palsu'])->assertForbidden();
        config(['services.whatsapp.app_secret' => '']);
        $this->postJson('/webhook/whatsapp', [], ['X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', '[]', '')])->assertForbidden();
        $this->get('/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=sahkan&hub.challenge=123')->assertOk()->assertSee('123');
        $this->get('/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=salah&hub.challenge=123')->assertForbidden();
    }

    public function test_balas_berhenti_dan_mula(): void
    {
        $this->meta();
        $c = $this->company();
        $c->ali->update(['wa_on' => true, 'mail_on' => false]);
        $this->borrow($c, 0);
        $this->artisan('alat:ingatkan');
        $this->artisan('alat:hantar');
        $say = fn ($t) => $this->hook(['messages' => [['from' => '60123456789', 'type' => 'text', 'text' => ['body' => $t]]]])->assertOk();
        $say('ok terima kasih');
        $this->assertTrue($c->ali->fresh()->wa_on);
        $say(' Berhenti. ');
        $this->assertFalse($c->ali->fresh()->wa_on);
        // Admin tak boleh hidupkan semula bagi pihak dia.
        $this->actingAs($c->admin)->put("/orang/{$c->ali->id}", ['name' => 'Ali', 'phone' => '0123456789', 'role' => 'staff', 'active' => 1, 'alerts' => 1, 'wa_on' => 1])->assertSessionHasNoErrors();
        $this->assertFalse($c->ali->fresh()->wa_on);
        $say('MULA');
        $this->assertTrue($c->ali->fresh()->wa_on);
        $say('stop');
        $this->actingAs($c->ali->fresh())->put('/akaun', ['name' => 'Ali', 'phone' => '0123456789', 'alerts' => 1, 'wa_on' => 1, 'mail_on' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($c->ali->fresh()->wa_on && $c->ali->fresh()->mail_on);
    }

    public function test_berhenti_emel(): void
    {
        $c = $this->company();
        $u = (new AlertMail($c->ali->load('team'), ['subject' => 'S', 'intro' => 'I', 'rows' => [['Hammer <b>', 'Pulang esok', false]], 'button' => 'B', 'url' => 'http://x']));
        $u->assertSeeInHtml('Hammer &lt;b&gt;', false);
        $this->get($u->stop)->assertOk()->assertSee('Ya, berhenti');
        $this->assertTrue($c->ali->fresh()->mail_on);
        $this->post($u->stop)->assertOk()->assertSee('Dah dihentikan');
        $this->assertFalse($c->ali->fresh()->mail_on);
        $this->get(preg_replace('#henti/\d+#', "henti/{$c->abu->id}", $u->stop))->assertForbidden();
    }

    public function test_halaman_admin_dan_ujian(): void
    {
        $this->meta();
        $a = $this->company();
        $b = $this->company('B');
        $this->borrow($b, 0);
        $this->artisan('alat:ingatkan');
        $this->actingAs($a->ali)->get('/peringatan')->assertForbidden();
        $this->actingAs($a->admin)->get('/peringatan')->assertOk()->assertSee('Belum ada mesej');
        $this->actingAs($b->admin)->get('/peringatan')->assertOk()->assertSee('Peringatan pulang');
        $this->actingAs($a->admin)->post('/peringatan/ujian', ['channel' => 'wa'])->assertSessionHasErrors('alat');
        $a->admin->update(['wa_on' => true]);
        $this->actingAs($a->admin->fresh())->post('/peringatan/ujian', ['channel' => 'wa'])->assertSessionHas('ok');
        Http::assertSent(fn (Request $r) => $r['template']['name'] === 'alatpinjam_sedia');
    }

    public function test_hantar_templat_kepada_meta(): void
    {
        Http::fake(['*/777/message_templates*' => fn (Request $r) => $r->method() === 'GET'
            ? Http::response(['data' => [['name' => 'alatpinjam_pulang', 'language' => 'ms', 'status' => 'APPROVED']]]) : Http::response(['id' => '1', 'status' => 'PENDING'])]);
        $this->artisan('alat:wa-templat --semak')->assertSuccessful();
        Http::assertSentCount(1);
        $this->artisan('alat:wa-templat')->assertSuccessful();
        // Lima templat dalam dua bahasa, dan satu daripadanya dah diluluskan.
        Http::assertSentCount(1 + 1 + 9);
        $this->assertSame(array_keys(WhatsApp::TEMPLATES['en']), array_keys(WhatsApp::TEMPLATES['ms']));
        foreach (array_merge(...array_map('array_values', array_values(WhatsApp::TEMPLATES))) as [$t, $x]) {
            preg_match_all('/\{\{(\d)\}\}/', $t, $m);
            $this->assertSame(range(1, count($x)), array_map('intval', $m[1]));
        }
    }
}
