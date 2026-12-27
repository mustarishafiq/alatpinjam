<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

/** Baca helaian pertama fail .xlsx atau .csv sebagai teks biasa: nombor baris => sel. */
class Sheet
{
    public const MAX_ROWS = 5000;

    private const MAX_COLS = 60;

    /** @return array<int, list<string>> */
    public static function read(string $path): array
    {
        $head = (string) file_get_contents($path, length: 8);
        if (str_starts_with($head, "\xD0\xCF\x11\xE0")) {
            self::fail(__('This file is in the old Excel format or has a password. Open it in Excel, then save it as .xlsx without a password.'));
        }
        try {
            $rows = str_starts_with($head, "PK\x03\x04") ? self::xlsx($path) : self::csv($path);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            self::fail(__('This file cannot be read. Save it again as .xlsx or .csv and try again.'));
        }

        return array_filter($rows, fn ($cells) => implode('', $cells) !== '');
    }

    private static function xlsx(string $path): array
    {
        // Fail kecil boleh mengembang jadi sangat besar. Semak saiz sebenar sebelum dibuka.
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true || $zip->locateName('[Content_Types].xml') === false) {
            self::fail(__('This is not an Excel .xlsx file.'));
        }
        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += $zip->statIndex($i)['size'] ?? 0;
        }
        $zip->close();
        if ($size > 80 * 1024 * 1024) {
            self::fail(__('This file is too large. Split it into several files.'));
        }

        $o = new Options;
        $o->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($o);
        $reader->open($path);
        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $n = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    self::guard(++$n);
                    $rows[$n] = array_map(
                        fn ($c) => self::text($c instanceof FormulaCell ? $c->getComputedValue() : $c->getValue()),
                        array_slice(array_values($row->getCells()), 0, self::MAX_COLS),
                    );
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    private static function csv(string $path): array
    {
        $s = (string) file_get_contents($path);
        if (str_starts_with($s, "\xFF\xFE") || str_starts_with($s, "\xFE\xFF")) {
            $s = mb_convert_encoding($s, 'UTF-8', 'UTF-16');
        } elseif (! mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
        }
        $s = preg_replace('/^\x{FEFF}/u', '', $s);
        if (str_contains($s, "\0")) {
            self::fail(__('This is not an Excel or CSV file.'));
        }
        // Excel guna koma, koma bertitik atau tab, ikut tetapan komputer.
        $first = strtok($s, "\r\n") ?: '';
        $sep = collect([',', ';', "\t"])->sortByDesc(fn ($d) => substr_count($first, $d))->first();
        $h = fopen('php://temp', 'r+');
        fwrite($h, str_replace(["\r\n", "\r"], "\n", $s));
        rewind($h);
        $rows = [];
        $n = 0;
        while (($c = fgetcsv($h, null, $sep, '"', '')) !== false) {
            self::guard(++$n);
            $rows[$n] = array_map(self::text(...), array_slice($c, 0, self::MAX_COLS));
        }
        fclose($h);

        return $rows;
    }

    private static function text(mixed $v): string
    {
        $v = match (true) {
            $v instanceof \DateTimeInterface => $v->format('Y-m-d'),
            is_bool($v) => $v ? '1' : '0',
            // Barkod panjang disimpan Excel sebagai nombor. Jangan biar jadi 9.55E+12.
            is_float($v) => floor($v) === $v ? number_format($v, 0, '', '') : (string) $v,
            is_scalar($v) => (string) $v,
            default => '',
        };

        return trim(preg_replace('/[\p{Z}\s]+/u', ' ', mb_scrub($v)));
    }

    private static function guard(int $n): void
    {
        if ($n > self::MAX_ROWS) {
            self::fail(__('This file has more than :n rows. Split it into several files.', ['n' => number_format(self::MAX_ROWS)]));
        }
    }

    private static function fail(string $m): never
    {
        throw ValidationException::withMessages(['file' => $m]);
    }
}
