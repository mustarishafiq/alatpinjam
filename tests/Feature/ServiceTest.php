<?php

namespace Tests\Feature;

use App\Mail\AlertMail;
use App\Models\Activity;
use App\Models\Item;
use App\Models\Notice;
use App\Models\ServiceLog;
use App\Models\ServicePlan;
use App\Models\Wait;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    private function add(object $c, array $d = [], ?Item $i = null)
    {
        return $this->actingAs($c->admin)->post('/tools/'.($i ?? $c->hammer)->id.'/plans', $d + ['name' => 'Tukar minyak', 'every' => 6, 'unit' => 'month', 'last_on' => $this->day(0)]);
    }

    private function plan(): ?ServicePlan
    {
        return ServicePlan::withoutGlobalScope('team')->latest('id')->first();
    }

    public function test_jadual_ikut_tarikh_dan_jam(): void
    {
        $c = $this->company();
        $this->travelTo('2027-01-31 10:00');
        $this->add($c, ['every' => 1, 'last_on' => '2027-01-31'])->assertSessionHasNoErrors();
        $this->assertSame('2027-02-28', $this->plan()->due_on->toDateString());
        $this->add($c, ['every' => null])->assertSessionHasErrors('every');
        $this->add($c, ['every' => null, 'every_hours' => 100])->assertSessionHasErrors('last_hours');
        $this->add($c, ['last_on' => $this->day(1)])->assertSessionHasErrors('last_on');
        $this->add($c, ['every' => null, 'every_hours' => 100, 'last_hours' => 250])->assertSessionHasNoErrors();
        $p = $this->plan();
        $this->assertSame([350, null, 250], [$p->due_hours, $p->due_on, $c->hammer->fresh()->meter]);
        $this->assertSame([null, 'soon', 'due'], [$p->stage(339), $p->stage(340), $p->stage(350)]);
        $this->assertSame(['Servis 10 jam lagi', 'Perlu servis sekarang', 'Lewat 5 jam'], [$p->dueText(340), $p->dueText(350), $p->dueText(355)]);
        $this->actingAs($c->admin)->get("/tools/{$c->hammer->id}")->assertOk()->assertSee('Setiap 100 jam')->assertSee('Meter 250 jam');
        $this->actingAs($c->ali)->get("/tools/{$c->hammer->id}")->assertOk()->assertSee('Setiap 100 jam')->assertDontSee('Tambah jadual');
    }

    public function test_guna_untuk_semua_unit_yang_sama(): void
    {
        $c = $this->company();
        $two = Item::create(['code' => 'HMR-002', 'name' => 'Hammer', 'meter' => 900]);
        Item::create(['code' => 'HMR-003', 'name' => 'Hammer', 'status' => 'retired']);
        $this->add($c, ['every_hours' => 100, 'last_hours' => 50, 'all' => 1])->assertSessionHas('ok', 'Jadual dah ditambah untuk 2 Hammer.');
        $this->assertSame([150, 1000], ServicePlan::orderBy('item_id')->pluck('due_hours')->all());
        $this->assertSame(900, $two->fresh()->meter);
    }

    public function test_rekod_servis_mula_semula_kiraan(): void
    {
        $c = $this->company();
        $this->add($c, ['every_hours' => 100, 'last_hours' => 0, 'last_on' => $this->day(-200)]);
        $p = $this->plan();
        $url = "/tools/{$c->hammer->id}/service";
        $go = fn ($d) => $this->actingAs($c->admin)->post($url, $d + ['done_on' => $this->day(0)]);
        $go([])->assertSessionHasErrors('alat');
        $go(['plans' => [$p->id]])->assertSessionHasErrors('alat');
        Storage::fake('local');
        $go(['plans' => [$p->id], 'other' => 'Tukar suis', 'hours' => 120, 'cost' => '85.50', 'vendor' => 'Kedai Lim', 'photo' => UploadedFile::fake()->image('r.jpg')])->assertSessionHasNoErrors();
        $l = ServiceLog::sole();
        $this->assertSame(['Tukar minyak, Tukar suis', '85.50', 120], [$l->work, $l->cost, $l->hours]);
        $this->assertSame([220, 120], [$p->fresh()->due_hours, $c->hammer->fresh()->meter]);
        $this->assertTrue($p->fresh()->due_on->gt(today()->addMonths(5)));
        $this->assertSame($c->stor->id, $c->hammer->fresh()->location_id);
        // Rekod lama tak mengundurkan jadual.
        $go(['plans' => [$p->id], 'hours' => 10, 'done_on' => $this->day(-30)])->assertSessionHasNoErrors();
        $this->assertSame([220, 120], [$p->fresh()->due_hours, $c->hammer->fresh()->meter]);
        $this->actingAs($c->admin)->get('/service')->assertOk()->assertSee('RM85.50');
        $this->assertStringContainsString('Tukar suis', $this->actingAs($c->admin)->get('/service/records.csv')->streamedContent());
        $this->actingAs($c->ali)->get("/tools/{$c->hammer->id}")->assertSee('Tukar minyak, Tukar suis')->assertDontSee('85.50');
        $this->actingAs($c->ali)->get('/activity')->assertOk()->assertSee('servis Hammer');
        $this->actingAs($c->admin)->delete("/service/{$l->id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing('photos/'.$l->photo);
    }

    public function test_tahan_pinjaman_bila_lewat_servis(): void
    {
        $c = $this->company();
        $this->add($c, ['every' => 1, 'last_on' => $this->day(-60), 'block' => 1]);
        $h = $c->hammer;
        $this->actingAs($c->ali)->post("/tools/{$h->id}/borrow", ['due' => $this->day(1)])->assertSessionHasErrors('alat');
        $this->actingAs($c->ali)->get("/tools/{$h->id}")->assertSee('Perlu servis dulu');
        $this->actingAs($c->ali)->get('/tools?status=available')->assertDontSee('HMR-001');
        $this->actingAs($c->ali)->get('/tools?status=service')->assertSee('HMR-001');
        $k = '/kiosk/'.$c->stor->kiosk_token;
        $this->get("$k?q=HMR-001")->assertSee('Alat ni perlu diservis dulu');
        $this->post("$k/borrow", ['item' => $h->id, 'user' => $c->ali->id, 'days' => 1])->assertSessionHasErrors('alat');
        Wait::create(['item_id' => $h->id, 'user_id' => $c->abu->id]);
        $this->actingAs($c->admin)->post("/tools/{$h->id}/service", ['plans' => [$this->plan()->id], 'done_on' => $this->day(0)])->assertSessionHasNoErrors();
        $this->assertTrue(Notice::where('user_id', $c->abu->id)->where('text', 'Hammer dah boleh diambil')->exists());
        $this->actingAs($c->ali)->post("/tools/{$h->id}/borrow", ['due' => $this->day(1)])->assertSessionHasNoErrors();
    }

    public function test_meter_masa_pulang_boleh_menahan_alat(): void
    {
        $c = $this->company();
        $this->add($c, ['every' => null, 'every_hours' => 100, 'last_hours' => 50, 'block' => 1]);
        $h = $c->hammer;
        $this->actingAs($c->ali)->post("/tools/{$h->id}/borrow", ['due' => $this->day(1)]);
        $this->actingAs($c->abu)->post("/tools/{$h->id}/queue");
        $this->actingAs($c->ali)->post("/tools/{$h->id}/return", ['meter' => 40])->assertSessionHasErrors('alat');
        $this->assertTrue($h->openLoan()->exists());
        $this->post('/kiosk/'.$c->stor->kiosk_token.'/return', ['item' => $h->id, 'condition' => 'baik', 'meter' => 160])->assertSessionHasNoErrors();
        $this->assertSame(['servis', 160], [$h->fresh()->state(), $h->fresh()->meter]);
        $this->assertSame(0, Item::free()->count());
        // Belum boleh diambil, jadi yang menunggu belum diberitahu dan masih dalam giliran.
        $this->assertSame(1, Wait::count());
        $this->assertFalse(Notice::where('user_id', $c->abu->id)->exists());
        $this->actingAs($c->admin)->post("/tools/{$h->id}/meter", ['meter' => 60])->assertSessionHasNoErrors();
        $this->assertSame('ada', $h->fresh()->state());
    }

    public function test_servis_siapkan_alat_yang_dibaiki(): void
    {
        $c = $this->company();
        $c->hammer->update(['status' => 'repair']);
        $this->actingAs($c->admin)->post("/tools/{$c->hammer->id}/service", ['other' => 'Tukar pemegang', 'done_on' => $this->day(0), 'ready' => 1])->assertSessionHasNoErrors();
        $this->assertSame('ready', $c->hammer->fresh()->status);
        $this->assertSame(['fixed', 'serviced'], Activity::orderBy('type')->pluck('type')->all());
    }

    public function test_peringatan_servis_kepada_admin(): void
    {
        Mail::fake();
        config(['mail.default' => 'array']);
        $c = $this->company();
        $this->add($c, ['every' => 10, 'unit' => 'day']);
        $run = function () {
            $this->artisan('alat:ingatkan')->assertSuccessful();
            $this->artisan('alat:ingatkan')->assertSuccessful();
        };
        // hari ke: jumlah notis setakat tu. 3 = dah dekat, 10 = sampai masa, 17 = seminggu lewat.
        foreach ([2 => 0, 3 => 1, 5 => 1, 10 => 2, 12 => 2, 17 => 3] as $day => $n) {
            $this->travelTo(now()->startOfDay()->addHours(8));
            $start ??= today()->copy();
            $this->travelTo($start->copy()->addDays($day)->addHours(8));
            $run();
            $this->assertSame($n, Notice::where('user_id', $c->admin->id)->count(), "hari $day");
        }
        $this->artisan('alat:hantar');
        Mail::assertSent(AlertMail::class, fn ($m) => $m->hasTo('bos.a@contoh.test') && $m->d['subject'] === 'Hammer perlu diservis');
        $this->assertSame(0, Notice::where('user_id', $c->ali->id)->count());
        $c->hammer->update(['status' => 'retired']);
        $this->travel(8)->days();
        $run();
        $this->assertSame(3, Notice::where('user_id', $c->admin->id)->count());
    }

    public function test_hanya_admin_syarikat_sendiri(): void
    {
        $a = $this->company();
        $b = $this->company('B');
        $this->add($b);
        $p = $this->plan();
        $this->actingAs($a->admin)->put("/plans/{$p->id}", [])->assertNotFound();
        $this->actingAs($a->admin)->delete("/plans/{$p->id}")->assertNotFound();
        $this->actingAs($a->admin)->post("/tools/{$b->hammer->id}/service", ['other' => 'x', 'done_on' => $this->day(0)])->assertNotFound();
        $this->actingAs($a->admin)->get('/service')->assertOk()->assertSee('Belum ada jadual servis');
        // Jadual syarikat lain tak boleh diselit.
        $this->actingAs($a->admin)->post("/tools/{$a->hammer->id}/service", ['plans' => [$p->id], 'done_on' => $this->day(0)])->assertSessionHasErrors('alat');
        foreach (['get' => '/service', 'post' => "/tools/{$b->hammer->id}/plans", 'delete' => "/plans/{$p->id}"] as $m => $u) {
            $this->actingAs($b->ali)->$m($u)->assertForbidden();
        }
        $this->actingAs($b->admin)->put("/plans/{$p->id}", ['name' => 'Servis penuh', 'every' => 1, 'unit' => 'year', 'last_on' => $this->day(0)])->assertSessionHasNoErrors();
        $this->assertSame(today()->addYear()->toDateString(), $this->plan()->due_on->toDateString());
        $this->actingAs($b->admin)->delete("/plans/{$p->id}");
        $this->assertNull($this->plan());
    }
}
