<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Location;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Import senarai alat. plan() cuma menyemak, save() menyemak sekali lagi dan menyimpan,
 * supaya perubahan antara semakan dan simpanan tidak menghasilkan rekod berganda.
 */
class ItemImport
{
    public const MAX_UNITS = 2000;

    /** Tajuk lajur dalam templat, dan nama lain yang biasa dipakai orang. */
    public const COLUMNS = [
        'name' => ['Tool name', 'nama alat', 'nama', 'alat', 'item', 'nama item', 'nama barang', 'barang', 'tool', 'tool name', 'item name', 'name', 'description', 'keterangan', 'perkara'],
        'code' => ['Code', 'kod', 'kod alat', 'kod ukiran', 'kod item', 'item code', 'tool code', 'asset no', 'asset code', 'asset id', 'no aset', 'kod aset'],
        'count' => ['Quantity', 'bilangan', 'bil unit', 'unit', 'kuantiti', 'qty', 'units', 'jumlah'],
        'place' => ['Storage place', 'tempat simpan', 'place', 'tempat', 'lokasi', 'location', 'stor', 'store', 'storage'],
        'shelf' => ['Shelf', 'rak', 'rack', 'bin'],
        'serial' => ['Serial no.', 'no siri', 'nombor siri', 'siri', 'serial', 'serial number', 's n'],
        'barcode' => ['Barcode', 'barkod', 'kod bar', 'upc', 'ean'],
        'price' => ['Unit price', 'harga seunit', 'harga', 'harga beli', 'harga rm', 'harga seunit rm', 'price', 'purchase price', 'cost', 'kos'],
        'notes' => ['Notes', 'nota', 'catatan', 'note', 'remark', 'remarks'],
    ];

    private const LIMITS = ['name' => 80, 'code' => 30, 'place' => 60, 'shelf' => 40, 'serial' => 80, 'barcode' => 120, 'notes' => 1000];

    private const ICONS = [
        'grinder' => ['grinder', 'canai', 'pengisar'], 'drill' => ['drill', 'gerudi'], 'hammer' => ['hammer', 'tukul', 'penukul'],
        'spanar' => ['spanar', 'spanner', 'wrench', 'sepana'], 'gergaji' => ['gergaji', 'saw', 'jigsaw'], 'pita' => ['pita ukur', 'tape measure', 'measuring tape'],
        'genset' => ['genset', 'generator', 'penjana'], 'tangga' => ['tangga', 'ladder'],
    ];

    /**
     * Padankan tajuk lajur dan pulangkan setiap baris ikut nama medan.
     *
     * @param  array<int, list<string>>  $sheet
     * @return array{rows: array<int, array<string, string>>, ignored: list<string>}
     */
    public static function map(array $sheet): array
    {
        $known = [];
        foreach (self::COLUMNS as $k => $names) {
            foreach ($names as $n) {
                $known[self::key($n)] = $k;
            }
        }
        // Ramai letak tajuk besar di atas jadual, jadi cari baris tajuk lajur dalam 15 baris pertama.
        foreach (array_slice($sheet, 0, 15, true) as $at => $cells) {
            $cols = $ignored = [];
            foreach ($cells as $i => $c) {
                $k = $known[self::key($c)] ?? null;
                if ($k && ! in_array($k, $cols, true)) {
                    $cols[$i] = $k;
                } elseif ($c !== '') {
                    $ignored[] = Str::limit($c, 40);
                }
            }
            if (! in_array('name', $cols, true) || (count($cols) < 2 && count(array_filter($cells, 'strlen')) > 1)) {
                continue;
            }
            $rows = [];
            foreach ($sheet as $n => $cells) {
                if ($n > $at) {
                    $row = [];
                    foreach ($cols as $i => $k) {
                        $row[$k] = $cells[$i] ?? '';
                    }
                    if (implode('', $row) !== '') {
                        $rows[$n] = $row;
                    }
                }
            }
            if (! $rows) {
                throw ValidationException::withMessages(['file' => __('There are column headings, but no tools under them yet.')]);
            }

            return ['rows' => $rows, 'ignored' => $ignored];
        }

        throw ValidationException::withMessages(['file' => __('Could not find a "Tool name" column. Make sure the first row has column headings, or use the template.')]);
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @return array{ready: list<array>, skipped: list<array>, bad: list<array>, places: list<string>, units: int}
     */
    public static function plan(array $rows): array
    {
        $codes = Item::pluck('code')->mapWithKeys(fn ($c) => [Str::upper($c) => true])->all();
        $names = Item::inUse()->pluck('name')->mapWithKeys(fn ($n) => [self::key($n) => true])->all();
        $tags = Tag::pluck('value')->mapWithKeys(fn ($v) => [Str::lower($v) => true])->all();
        $places = Location::pluck('name')->mapWithKeys(fn ($n) => [self::key($n) => $n])->all();
        $ready = $skipped = $bad = $new = $seen = [];
        $units = 0;

        foreach ($rows as $n => $r) {
            $r += array_fill_keys(array_keys(self::COLUMNS), '');
            $code = Str::upper($r['code']);
            $count = $r['count'] === '' ? 1 : (ctype_digit($r['count']) ? (int) $r['count'] : 0);
            $bar = Str::lower($r['barcode']);
            $r['price'] = trim(preg_replace('/^rm\s*|[,\s]/i', '', $r['price']));
            $why = [];
            if ($r['price'] !== '' && (! preg_match('/^\d+(\.\d+)?$/', $r['price']) || $r['price'] > 9999999)) {
                $why[] = __('The price must be a number, for example 120.50.');
            }
            if ($r['name'] === '') {
                $why[] = __('The tool name is empty.');
            }
            foreach (self::LIMITS as $k => $max) {
                if (mb_strlen($r[$k]) > $max) {
                    $why[] = __(':columns is longer than :max characters.', ['columns' => __(self::COLUMNS[$k][0]), 'max' => $max]);
                }
            }
            if ($code !== '' && ! preg_match('/^[A-Z0-9][A-Z0-9.\-]*$/', $code)) {
                $why[] = __('Code ":code" can only have letters, numbers, dots and dashes.', ['code' => $code]);
            }
            if ($count < 1 || $count > 200) {
                $why[] = __('The quantity must be a number from 1 to 200.');
            } elseif ($count > 1 && ($code !== '' || $r['serial'] !== '' || $bar !== '')) {
                $why[] = __('Code, serial no. and barcode are for one unit only. Use one row per unit.');
            }
            if ($why === [] && $code !== '' && isset($codes[$code])) {
                $skipped[] = ['row' => $n, 'name' => $r['name'], 'why' => __('Code :code is already in the system.', ['code' => $code])];

                continue;
            }
            if ($code !== '' && isset($seen[$code])) {
                $why[] = __('Code :code is the same as in row :seen.', ['code' => $code, 'seen' => $seen[$code]]);
            }
            if ($bar !== '' && isset($tags[$bar])) {
                $why[] = is_int($tags[$bar]) ? __('The barcode is the same as in row :tags.', ['tags' => $tags[$bar]]) : __('This barcode is already used by another tool.');
            }
            if ($why === [] && $units + $count > self::MAX_UNITS) {
                $why[] = __('More than :n units in one file. Put the rest in another file.', ['n' => number_format(self::MAX_UNITS)]);
            }
            if ($why) {
                $bad[] = ['row' => $n, 'name' => $r['name'], 'why' => implode(' ', $why)];

                continue;
            }
            if ($code !== '') {
                $seen[$code] = $n;
            }
            if ($bar !== '') {
                $tags[$bar] = $n;
            }
            $place = null;
            if ($r['place'] !== '') {
                $k = self::key($r['place']);
                if (! isset($places[$k])) {
                    $places[$k] = $new[] = $r['place'];
                }
                $place = $places[$k];
            }
            $units += $count;
            $ready[] = ['row' => $n, 'code' => $code, 'count' => $count, 'place' => $place, 'icon' => self::icon($r['name']),
                'twin' => $code === '' && isset($names[self::key($r['name'])])] + $r;
        }

        return ['ready' => $ready, 'skipped' => $skipped, 'bad' => $bad, 'places' => $new, 'units' => $units];
    }

    /** @param array<int, array<string, string>> $rows */
    public static function save(array $rows): int
    {
        return DB::transaction(function () use ($rows) {
            $plan = self::plan($rows);
            foreach ($plan['places'] as $name) {
                Location::create(['name' => $name, 'kind' => self::kind($name)]);
            }
            $ids = Location::pluck('id', 'name');
            $used = Item::pluck('code')->merge(array_column($plan['ready'], 'code'))->filter()->mapWithKeys(fn ($c) => [Str::upper($c) => true])->all();
            $last = [];
            foreach ($plan['ready'] as $r) {
                for ($k = 0; $k < $r['count']; $k++) {
                    $code = $r['code'] ?: self::nextCode($r['name'], $used, $last);
                    $home = $r['place'] === null ? null : $ids[$r['place']];
                    $i = Item::create([
                        'code' => $code, 'name' => $r['name'], 'icon' => $r['icon'], 'serial' => $r['serial'] ?: null, 'price' => $r['price'] === '' ? null : round((float) $r['price'], 2), 'notes' => $r['notes'] ?: null,
                        'shelf' => $r['shelf'] ?: null, 'home_id' => $home, 'location_id' => $home, 'seen_at' => now(),
                    ]);
                    $i->tags()->create(['value' => Tag::freshValue()]);
                    if ($r['barcode'] !== '') {
                        $i->tags()->create(['value' => $r['barcode'], 'ours' => false]);
                    }
                }
            }

            return $plan['units'];
        });
    }

    /** Sama macam Item::nextCode, tapi tak tanya pangkalan data untuk setiap unit. */
    private static function nextCode(string $name, array &$used, array &$last): string
    {
        $p = Item::prefix($name);
        if (! isset($last[$p])) {
            $last[$p] = 0;
            foreach ($used as $c => $_) {
                if (preg_match('/^'.$p.'-(\d{1,9})/', (string) $c, $m)) {
                    $last[$p] = max($last[$p], (int) $m[1]);
                }
            }
        }
        $code = sprintf('%s-%03d', $p, ++$last[$p]);
        $used[$code] = true;

        return $code;
    }

    private static function icon(string $name): ?string
    {
        $n = ' '.self::key($name).' ';
        foreach (self::ICONS as $icon => $words) {
            foreach ($words as $w) {
                if (str_contains($n, " $w ")) {
                    return $icon;
                }
            }
        }

        return null;
    }

    private static function kind(string $name): string
    {
        $n = self::key($name);

        return match (true) {
            (bool) preg_match('/\b(site|tapak|projek|project)\b/', $n) => 'site',
            (bool) preg_match('/\b(bengkel|workshop)\b/', $n) => 'bengkel',
            default => 'stor',
        };
    }

    private static function key(string $s): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower(Str::ascii($s) ?: $s)));
    }
}
