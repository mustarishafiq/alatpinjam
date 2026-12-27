<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Location;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function csv(string $s, string $name = 'alat.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $s);
    }

    private function xlsx(array $rows): UploadedFile
    {
        $p = tempnam(sys_get_temp_dir(), 'uji');
        $w = new Writer;
        $w->openToFile($p);
        foreach ($rows as $r) {
            $w->addRow(Row::fromValues($r));
        }
        $w->addNewSheetAndMakeItCurrent();
        $w->addRow(Row::fromValues(['Nama alat']));
        $w->addRow(Row::fromValues(['Helaian kedua']));
        $w->close();
        $f = $this->csv(file_get_contents($p), 'alat.xlsx');
        unlink($p);

        return $f;
    }

    public function test_excel_disemak_dulu_kemudian_masuk(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->post('/tools/import', ['file' => $this->xlsx([
            ['SENARAI ALAT 2026'],
            [],
            ['Bil', 'Item', 'Qty', 'Location', 'Rak', 'Barcode', 'Kod'],
            [1, 'Hammer', 3, 'stor  a', 'B2', '', ''],
            [2, 'Drill Bosch', '', 'Site Baru', '', 9556001234567, 'drl-9'],
            [3, 'Hammer lama', 1, '', '', '', 'HMR-001'],
            [4, '', 2, '', '', '', ''],
        ])])->assertRedirect('/tools/import/check');
        $this->in($c->team);
        $this->assertSame(1, Item::count());
        $this->actingAs($c->admin)->get('/tools/import/check')->assertOk()->assertSee('Masukkan 4 alat')->assertSee('Site Baru')
            ->assertSee('Baris 7')->assertSee('Nama alat kosong')->assertSee('Kod HMR-001 dah ada')->assertSee('Bil')->assertDontSee('Helaian kedua');

        $this->actingAs($c->admin)->post('/tools/import/check')->assertRedirect('/tools')->assertSessionHas('ok', '4 alat dah dimasukkan.');
        $this->in($c->team);
        $this->assertSame(5, Item::count());
        $ham = Item::where('name', 'Hammer')->where('code', 'like', 'HAM-%')->with('tags')->get();
        $this->assertSame(['HAM-001', 'HAM-002', 'HAM-003'], $ham->pluck('code')->sort()->values()->all());
        $this->assertTrue($ham->every(fn ($i) => $i->home_id === $c->stor->id && $i->icon === 'hammer' && $i->tags->count() === 1));
        $this->assertSame('site', Location::where('name', 'Site Baru')->sole()->kind);
        $this->actingAs($c->ali)->get('/scan?q=9556001234567')->assertRedirect('/tools/'.Item::where('code', 'DRL-9')->value('id'));

        // Tekan sekali lagi tak masukkan dua kali.
        $this->actingAs($c->admin)->post('/tools/import/check')->assertSessionHasErrors('file');
        $this->in($c->team);
        $this->assertSame(5, Item::count());
    }

    public function test_csv_ikut_pelbagai_tetapan_excel(): void
    {
        $c = $this->company();
        foreach ([
            "\u{FEFF}Nama alat;Bilangan\r\nSpanar;2\r\n",
            "\xFF\xFE".mb_convert_encoding("Nama alat\tTempat\nGergaji\tStor Café\n", 'UTF-16LE'),
            "Nama,Nota\n\"Tangga, besar\",Caf\xE9\n",
        ] as $s) {
            $this->actingAs($c->admin)->post('/tools/import', ['file' => $this->csv($s)])->assertRedirect('/tools/import/check');
            $this->actingAs($c->admin)->post('/tools/import/check')->assertSessionHas('ok');
        }
        $this->in($c->team);
        $this->assertSame(2, Item::where('name', 'Spanar')->count());
        $this->assertSame('Stor Café', Item::where('name', 'Gergaji')->sole()->home->name);
        $this->assertSame('Café', Item::where('name', 'Tangga, besar')->sole()->notes);
    }

    public function test_baris_bermasalah_diterangkan(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->post('/tools/import', ['file' => $this->csv(implode("\n", [
            'Nama alat,Kod,Bilangan,Barkod', 'A,X-1,,', 'B,x-1,,', 'C,,banyak,', 'D,Y 1,,', 'E,Z-1,3,', 'F,,,777', 'G,,,777', 'H,,,'.$c->tag->value, str_repeat('n', 81).',,,',
        ]))]);
        $this->actingAs($c->admin)->get('/tools/import/check')->assertSee('Masukkan 2 alat')
            ->assertSee('sama dengan baris 2')->assertSee('nombor 1 hingga 200')->assertSee('hanya boleh ada huruf')->assertSee('satu baris setiap unit')
            ->assertSee('Barkod sama dengan baris 7')->assertSee('dipakai oleh alat lain')->assertSee('lebih 80 huruf');
    }

    public function test_fail_salah_ditolak_dengan_sebab(): void
    {
        $c = $this->company();
        foreach ([
            [$this->csv("Warna,Harga\nMerah,2\n"), 'Lajur "Nama alat" tak dijumpai'],
            [$this->csv("Nama alat,Kod\n"), 'belum ada alat'],
            [$this->csv("\xD0\xCF\x11\xE0lama", 'a.xls'), 'format Excel lama'],
            [$this->csv("PK\x03\x04rosak", 'a.xlsx'), 'bukan fail Excel'],
            [$this->csv('x', 'a.pdf'), '.xlsx atau .csv'],
            [$this->csv("Nama alat\n".str_repeat("A\n", 5001)), '5,000 baris'],
        ] as [$f, $m]) {
            $this->actingAs($c->admin)->post('/tools/import', ['file' => $f])->assertSessionHasErrors('file');
            $this->assertStringContainsString($m, session('errors')->first('file'));
        }
        $this->actingAs($c->admin)->get('/tools/import/check')->assertRedirect('/tools/import');
    }

    public function test_admin_sahaja_dan_syarikat_terasing(): void
    {
        $a = $this->company();
        $b = $this->company('B');
        foreach (['/tools/import', '/tools/import/check', '/tools/import/template.xlsx'] as $u) {
            $this->actingAs($a->ali)->get($u)->assertForbidden();
        }
        $this->actingAs($a->ali)->post('/tools/import', ['file' => $this->csv("Nama\nA")])->assertForbidden();
        $this->actingAs($a->ali)->post('/tools/import/check')->assertForbidden();
        $this->actingAs($a->admin)->post('/tools/import', ['file' => $this->csv("Nama,Tempat\nRahsia A,Stor B\n")]);
        $this->actingAs($b->admin)->get('/tools/import/check')->assertRedirect('/tools/import');
        $this->actingAs($a->admin)->post('/tools/import/check')->assertSessionHas('ok');
        // Nama tempat sama dengan syarikat lain tetap jadi tempat sendiri.
        $this->in($b->team);
        $this->assertSame(1, Item::count());
        $this->in($a->team);
        $this->assertNotSame($b->stor->id, Item::where('name', 'Rahsia A')->sole()->home_id);
    }

    public function test_templat_boleh_diisi_terus(): void
    {
        $c = $this->company();
        $r = $this->actingAs($c->admin)->get('/tools/import/template.xlsx')->assertOk();
        $f = $this->csv(file_get_contents($r->baseResponse->getFile()->getPathname()), 'templat.xlsx');
        $this->actingAs($c->admin)->post('/tools/import', ['file' => $f])->assertSessionHasErrors('file');
        $this->assertStringContainsString('belum ada alat', session('errors')->first('file'));
    }

    public function test_dua_ribu_unit(): void
    {
        $c = $this->company();
        $this->actingAs($c->admin)->post('/tools/import', ['file' => $this->csv("Nama,Qty\n".implode("\n", array_map(fn ($n) => "Alat $n,200", range(1, 11))))]);
        $this->actingAs($c->admin)->post('/tools/import/check')->assertSessionHas('ok', '2000 alat dah dimasukkan.');
        $this->in($c->team);
        $this->assertSame(2001, Item::distinct()->count('code'));
        $this->assertSame(2001, Tag::count());
    }
}
