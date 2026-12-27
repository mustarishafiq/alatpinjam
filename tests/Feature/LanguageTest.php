<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\Item;
use App\Models\Loan;
use App\Models\Location;
use App\Models\Notice;
use App\Models\Outbox;
use App\Models\Team;
use App\Models\User;
use App\Support\ItemImport;
use App\Support\ToolDesk;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** English ialah bahasa asal sistem. Kunci terjemahan ialah ayat English, dan lang/ms.json memegang ayat Melayu. */
class LanguageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['app.locale' => 'en']);
        app()->setLocale('en');
    }

    /** @return array<string, string> */
    private static function malay(): array
    {
        return json_decode(file_get_contents(lang_path('ms.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_setiap_ayat_dalam_kod_ada_terjemahan(): void
    {
        $ms = self::malay();
        $missing = [];
        $used = 0;
        foreach (Finder::create()->files()->name('*.php')->in([app_path(), resource_path('views'), base_path('routes')]) as $f) {
            preg_match_all("/(?:__|trans_choice)\\('((?:[^'\\\\]|\\\\.)*)'/", $f->getContents(), $m);
            foreach ($m[1] as $k) {
                $used++;
                isset($ms[$k = stripslashes($k)]) || $missing[] = "{$f->getRelativePathname()}: $k";
            }
        }
        $this->assertGreaterThan(700, $used);
        $this->assertSame([], $missing);

        $names = function (string $s) {
            preg_match_all('/:([a-z_]\w*)/', $s, $m);

            return collect($m[1])->unique()->sort()->values()->all();
        };
        foreach ($ms as $en => $text) {
            if (! str_contains($en, ':actionText')) {
                $this->assertSame($names($en), $names($text), $en);
            }
        }
        foreach ([Outbox::STATES, Outbox::KINDS, Location::KINDS, Item::ICONS, array_map(fn ($c) => $c[0], ItemImport::COLUMNS)] as $list) {
            foreach ($list as $t) {
                $this->assertArrayHasKey($t, $ms);
            }
        }
        $flat = fn ($a) => array_keys(collect($a)->except('attributes')->dot()->all());
        $this->assertSame($flat(require lang_path('en/validation.php')), $flat(require lang_path('ms/validation.php')));
    }

    public function test_asal_english_dan_boleh_tukar(): void
    {
        $this->get('/login')->assertSee('lang="en"', false)->assertSee('Who has the tools today?')->assertSee('Bahasa Melayu');
        $this->from('/login')->post('/language/ms')->assertRedirect('/login')->assertCookie(SetLocale::COOKIE, 'ms');
        $this->post('/language/xx')->assertNotFound();
        $this->withCookie(SetLocale::COOKIE, 'ms')->get('/login')->assertSee('lang="ms"', false)->assertSee('Siapa pegang alat hari ni?');
        $this->withCookie(SetLocale::COOKIE, 'ms')->get('/tak-wujud')->assertNotFound()->assertSee('Tak jumpa');

        // Pilihan sebelum log masuk ikut ke dalam akaun, tapi tak menukar akaun yang dah ada pilihan.
        $c = $this->company();
        $enter = fn ($u) => $this->withCookie(SetLocale::COOKIE, 'ms')->post('/login', ['email' => $u->email, 'password' => 'rahsia123'])->assertRedirect('/');
        $enter($c->ali);
        $this->assertSame('ms', $c->ali->fresh()->locale);
        $this->post('/logout');
        $c->abu->update(['locale' => 'en']);
        $enter($c->abu);
        $this->get('/')->assertSee('lang="en"', false);
        $this->post('/logout');
        $this->post('/language/ms');
        $enter($c->abu);
        $this->assertSame('ms', $c->abu->fresh()->locale);
        $this->post('/language/en');
        $this->assertSame('en', $c->abu->fresh()->locale);
        $this->post('/language/ms');
        $this->assertSame('ms', $c->abu->fresh()->locale);
        $this->get('/account')->assertSee('lang="ms"', false)->assertSee('Keluar');
    }

    public function test_orang_baru_ikut_bahasa_yang_menjemput(): void
    {
        $c = $this->company();
        $c->admin->update(['locale' => 'ms']);
        $this->actingAs($c->admin)->post('/people', ['name' => 'Baru', 'phone' => '']);
        $u = User::where('name', 'Baru')->first();
        $this->assertSame('ms', $u->locale);
        $path = parse_url($u->newInvite(), PHP_URL_PATH);
        auth()->logout();
        $this->flushSession();
        $this->get($path)->assertOk()->assertSee('Hai Baru');
        $this->withCookie(SetLocale::COOKIE, 'en')->post($path, ['email' => 'baru@contoh.test', 'password' => 'rahsia123', 'password_confirmation' => 'rahsia123'])->assertRedirect('/');
        $this->assertSame('en', $u->fresh()->locale);
    }

    public function test_peringatan_ikut_bahasa_penerima(): void
    {
        config(['mail.default' => 'array', 'services.whatsapp' => ['token' => 'uji', 'phone_id' => '555', 'version' => 'v26.0', 'prefix' => 'alatpinjam_']]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.X']]])]);
        $c = $this->company();
        $c->ali->update(['locale' => 'ms', 'wa_on' => true]);
        $c->admin->update(['locale' => null]);
        app(ToolDesk::class)->lend($c->hammer, $c->ali, today(), []);
        Loan::query()->update(['due_on' => today()->subDay()]);
        $this->artisan('alat:ingatkan');
        $this->artisan('alat:hantar')->expectsOutputToContain('messages sent.');
        $this->assertSame('Hammer: lewat 1 hari', Notice::where('user_id', $c->ali->id)->value('text'));
        $this->assertSame('Ali has not returned Hammer', Notice::where('user_id', $c->admin->id)->value('text'));
        Http::assertSent(fn (Request $r) => $r['template']['language']['code'] === 'ms' && str_contains($r['template']['components'][0]['parameters'][2]['text'], 'Lewat 1 hari'));
        $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->mapWithKeys(fn ($m) => [$m->getEnvelope()->getRecipients()[0]->getAddress() => $m->getOriginalMessage()]);
        $this->assertSame('1 tool is overdue', $mail[$c->admin->email]->getSubject());
        $this->assertStringContainsString('Hi Bos.', $mail[$c->admin->email]->getHtmlBody());
        $this->assertStringContainsString('1 day late', $mail[$c->admin->email]->getTextBody());
        $this->assertStringContainsString('lang="ms"', $mail[$c->ali->email]->getHtmlBody());
        $this->assertStringContainsString('Hai Ali.', $mail[$c->ali->email]->getTextBody());
        $this->assertSame('en', app()->getLocale());

        // Sebab gagal disimpan sekali, dan dibaca dalam bahasa masing-masing.
        $m = Outbox::withoutGlobalScope('team')->first()->forceFill(['error' => 'The WhatsApp token has expired or is invalid. (code 190)']);
        $this->assertSame('The WhatsApp token has expired or is invalid. (code 190)', $m->reason());
        app()->setLocale('ms');
        $this->assertStringEndsWith('(kod 190)', $m->reason());
        $this->assertStringNotContainsString('expired', $m->reason());
    }

    public function test_templat_import_dalam_dua_bahasa(): void
    {
        $c = $this->company();
        foreach (['en' => 'Tool name', 'ms' => 'Nama alat'] as $lang => $first) {
            $c->admin->update(['locale' => $lang]);
            $file = $this->actingAs($c->admin->fresh())->get('/tools/import/template.xlsx')->assertOk()->baseResponse->getFile()->getPathname();
            $r = new Reader;
            $r->open($file);
            foreach ($r->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $head = $row->toArray();
                    break 2;
                }
            }
            $r->close();
            $this->assertSame($first, $head[0]);
            $map = ItemImport::map([1 => $head, 2 => array_map(fn ($i) => "v$i", array_keys($head))]);
            $this->assertSame([], $map['ignored']);
            $this->assertSame(array_combine(array_keys(ItemImport::COLUMNS), array_map(fn ($i) => "v$i", array_keys($head))), $map['rows'][2]);
        }
    }

    /** Buka setiap halaman dan cari perkataan yang hanya ada dalam bahasa satu lagi. */
    public function test_tiada_bahasa_bercampur(): void
    {
        $words = fn (array $s) => array_unique(preg_match_all('/[a-z]{3,}/', mb_strtolower(implode(' ', $s)), $m) ? $m[0] : []);
        $ms = self::malay();
        $en = $words(array_keys($ms));
        $my = $words(array_values($ms));

        (new DatabaseSeeder)->run();
        $farid = User::where('name', 'Farid')->first();
        $this->crawl($farid, 'en', array_diff($my, $en, ['bahasa']));
        $this->crawl(User::where('name', 'Ali')->first(), 'en', array_diff($my, $en, ['bahasa']));

        // Data contoh dalam English, jadi untuk arah satu lagi hanya ayat sistem yang disemak.
        $c = $this->company('B');
        $this->crawl($c->admin, 'ms', array_diff($en, $my, ['english', 'hammer', 'site', 'bos', 'abu', 'ali', 'photo', 'contoh']));
    }

    private function crawl(User $u, string $lang, array $foreign): void
    {
        $u->forceFill(['locale' => $lang])->save();
        $this->in(Team::find($u->team_id));
        $foreign = array_flip($foreign);
        $key = str_pad((string) $u->id, 40, 'q');
        $todo = ['/', '/kiosk/'.$key];
        Location::first()->update(['kiosk_token' => $key]);
        $seen = $bad = [];
        while ($todo && count($seen) < 90) {
            $url = array_shift($todo);
            $shape = preg_replace('/\d+/', '1', $url);
            if (isset($seen[$url]) || (($n[$shape] ?? 0) >= 11)) {
                continue;
            }
            $seen[$url] = true;
            $n[$shape] = ($n[$shape] ?? 0) + 1;
            $r = str_starts_with($url, '/kiosk') ? $this->withCookie(SetLocale::COOKIE, $lang)->get($url) : $this->actingAs($u->fresh())->get($url);
            if (! $r->isOk() || ! str_contains((string) $r->headers->get('Content-Type'), 'html')) {
                $this->assertLessThan(500, $r->getStatusCode(), $url);

                continue;
            }
            $html = preg_replace('#<(script\b|style\b|form method="post" class="bahasa").*?</(script|style|form)>#s', ' ', $r->getContent());
            preg_match_all('/href="([^"#]+)/', $html, $l);
            foreach ($l[1] as $h) {
                $h = html_entity_decode($h);
                $p = parse_url($h, PHP_URL_PATH) ?: '/';
                if (parse_url($h, PHP_URL_HOST) === 'localhost' && ! preg_match('#\.(css|js|svg|png|webp|woff2|webmanifest)$#', $p)) {
                    $todo[] = $p.(($q = parse_url($h, PHP_URL_QUERY)) ? "?$q" : '');
                }
            }
            preg_match_all('/(?:aria-label|placeholder|title|alt|data-confirm|data-n-alat|data-text)="([^"]*)"/', $html, $at);
            $text = mb_strtolower(html_entity_decode(strip_tags(str_replace('<', ' <', $html)).' '.implode(' ', $at[1]), ENT_QUOTES));
            preg_match_all('/(?<![\w@.])[a-z]{3,}(?![\w@])/', $text, $w);
            foreach (array_unique($w[0]) as $x) {
                isset($foreign[$x]) && $bad[$x][] = $url;
            }
        }
        $this->assertGreaterThan($u->isAdmin() ? 25 : 12, count($seen));
        $this->assertSame([], array_map(fn ($b) => implode(' ', array_slice($b, 0, 3)), $bad), $lang);
    }
}
