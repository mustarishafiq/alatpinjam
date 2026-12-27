<?php

use App\Support\Tenant;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

function tarikh(CarbonInterface $d, bool $hari = false): string
{
    $f = $d->year === today()->year || abs(today()->diffInDays($d)) < 60 ? 'j M' : 'j M Y';

    return ($hari ? $d->locale('ms')->translatedFormat('l').', ' : '').$d->locale('ms')->translatedFormat($f);
}

function bila(Carbon $t): string
{
    $jam = $t->format('g.i').' '.match (true) {
        $t->hour < 12 => 'pagi',
        $t->hour < 14 => 'tengah hari',
        $t->hour < 19 => 'petang',
        default => 'malam',
    };

    return match (true) {
        $t->isToday() => "Hari ini, $jam",
        $t->isYesterday() => "Semalam, $jam",
        default => tarikh($t).", $jam",
    };
}

/** Gambar muat naik hanya boleh dibuka oleh syarikat yang memilikinya. */
function gambar(?string $path): ?string
{
    if (! $path) {
        return null;
    }
    $kiosk = app(Tenant::class)->kiosk;

    return $kiosk ? route('kiosk.photo', [$kiosk, $path]) : route('photo', $path);
}
