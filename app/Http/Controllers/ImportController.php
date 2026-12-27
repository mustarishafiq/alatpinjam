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
            'file.required' => __('Choose an Excel file first.'), 'file.uploaded' => __('The file could not be uploaded. The limit is 5 MB.'),
            'file.max' => __('This file is over 5 MB. Split it into several files.'), 'file.extensions' => __('Use an .xlsx or .csv file.'),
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
            : redirect()->route('import')->withErrors(['file' => __('No file to check. Choose a file first.')]);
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
            return redirect()->route('import.check')->withErrors(['file' => __('The tool list is being updated. Wait a moment and try again.')]);
        }

        return $n ? redirect()->route('items')->with('ok', trans_choice(':n tool added.|:n tools added.', $n, ['n' => $n]))
            : redirect()->route('items')->withErrors(['file' => __('No new tools to add. This list may already be in.')]);
    }

    public function template()
    {
        $path = tempnam(sys_get_temp_dir(), 'templat');
        $w = new Writer;
        $w->openToFile($path);
        $head = array_map(fn ($c) => __($c[0]), array_values(ItemImport::COLUMNS));
        $bold = (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('00804A');
        $place = Location::orderBy('name')->value('name') ?? __('Main store');
        $sheet = $w->getCurrentSheet();
        $sheet->setName(__('Tools'));
        $this->widths($sheet);
        $w->addRow(Row::fromValues($head, $bold));
        $sheet = $w->addNewSheetAndMakeItCurrent();
        $sheet->setName(__('Example'));
        $this->widths($sheet);
        $w->addRow(Row::fromValues($head, $bold));
        foreach ([
            [__('Hammer'), '', 5, $place, __('Shelf B2'), '', '', 28, __('Codes are made for all 5 units')],
            [__('Bosch drill'), 'DRL-101', 1, $place, __('Shelf A1'), 'SN48213', '9556001234567', 320, ''],
            [__('6 ft ladder'), '', 2, 'Site A', '', '', '', '', __('New places are created for you')],
        ] as $row) {
            $w->addRow(Row::fromValues($row));
        }
        $w->close();

        return response()->download($path, __('tool-template').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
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
