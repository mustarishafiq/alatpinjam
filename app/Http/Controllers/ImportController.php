<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Support\ItemImport;
use App\Support\Sheet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class ImportController extends Controller
{
    public function form()
    {
        return view('items.import');
    }

    public function read(Request $r)
    {
        $r->validate(['file' => 'required|file|max:5120|extensions:xlsx,xls,csv,txt'], [
            'file.required' => 'Pilih fail Excel dulu.', 'file.uploaded' => 'Fail tak dapat dimuat naik. Had saiz ialah 5 MB.',
            'file.max' => 'Fail ni lebih 5 MB. Pecahkan kepada beberapa fail.', 'file.extensions' => 'Guna fail .xlsx atau .csv.',
        ]);
        $data = ItemImport::map(Sheet::read($r->file('file')->getRealPath()));
        $data['file'] = mb_scrub(basename($r->file('file')->getClientOriginalName()));
        Storage::disk('local')->put($this->path($r), json_encode($data, JSON_THROW_ON_ERROR));

        return redirect()->route('import.check');
    }

    public function check(Request $r)
    {
        $d = $this->draft($r);

        return $d ? view('items.import-check', ['d' => $d, 'plan' => ItemImport::plan($d['rows'])])
            : redirect()->route('import')->withErrors(['file' => 'Tak ada fail untuk disemak. Pilih fail dulu.']);
    }

    public function save(Request $r)
    {
        // Tekan dua kali tak akan masukkan senarai yang sama dua kali.
        $n = Cache::lock('import-'.$r->user()->team_id, 120)->get(function () use ($r) {
            $d = $this->draft($r);
            if (! $d) {
                return 0;
            }
            try {
                $n = ItemImport::save($d['rows']);
            } catch (UniqueConstraintViolationException) {
                return -1; // Orang lain tambah kod yang sama pada saat yang sama. Tiada apa disimpan.
            }
            Storage::disk('local')->delete($this->path($r));

            return $n;
        });
        if ($n === false || $n === -1) {
            return redirect()->route('import.check')->withErrors(['file' => 'Senarai alat sedang dikemas kini. Tunggu sekejap dan cuba lagi.']);
        }

        return $n ? redirect()->route('items')->with('ok', "$n alat dah dimasukkan.")
            : redirect()->route('items')->withErrors(['file' => 'Tak ada alat baru untuk dimasukkan. Senarai ni mungkin dah masuk tadi.']);
    }

    public function template()
    {
        $path = tempnam(sys_get_temp_dir(), 'templat');
        $w = new Writer;
        $w->openToFile($path);
        $head = array_map(fn ($c) => $c[0], array_values(ItemImport::COLUMNS));
        $bold = (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('00804A');
        $place = Location::orderBy('name')->value('name') ?? 'Stor Utama';
        $sheet = $w->getCurrentSheet();
        $sheet->setName('Alat');
        $this->widths($sheet);
        $w->addRow(Row::fromValues($head, $bold));
        $sheet = $w->addNewSheetAndMakeItCurrent();
        $sheet->setName('Contoh');
        $this->widths($sheet);
        $w->addRow(Row::fromValues($head, $bold));
        foreach ([
            ['Hammer', '', 5, $place, 'Rak B2', '', '', 28, 'Kod dibuat sendiri untuk 5 unit'],
            ['Drill Bosch', 'DRL-101', 1, $place, 'Rak A1', 'SN48213', '9556001234567', 320, ''],
            ['Tangga 6 kaki', '', 2, 'Site A', '', '', '', '', 'Tempat baru dibuat sendiri'],
        ] as $row) {
            $w->addRow(Row::fromValues($row));
        }
        $w->close();

        return response()->download($path, 'templat-alat.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    private function widths($sheet): void
    {
        foreach ([26, 14, 11, 22, 12, 16, 18, 14, 36] as $i => $w) {
            $sheet->setColumnWidth($w, $i + 1);
        }
    }

    private function path(Request $r): string
    {
        return "imports/{$r->user()->team_id}-{$r->user()->id}.json";
    }

    private function draft(Request $r): ?array
    {
        $s = Storage::disk('local');
        $p = $this->path($r);

        return $s->exists($p) && $s->lastModified($p) > now()->subDay()->timestamp ? json_decode($s->get($p), true) : null;
    }
}
