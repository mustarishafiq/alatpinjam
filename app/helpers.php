<?php

use App\Support\Tenant;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

function tarikh(CarbonInterface $d, bool $hari = false): string
{
    $f = $d->year === today()->year || abs(today()->diffInDays($d)) < 60 ? 'j M' : 'j M Y';
    $d = $d->copy()->locale(app()->getLocale());

    return ($hari ? $d->translatedFormat('l').', ' : '').$d->translatedFormat($f);
}

/** 9:40 pm dalam English, 9.40 malam dalam Melayu. */
function jam(CarbonInterface $t): string
{
    return app()->getLocale() !== 'ms' ? $t->format('g:i a') : $t->format('g.i').' '.match (true) {
        $t->hour < 12 => 'pagi',
        $t->hour < 14 => 'tengah hari',
        $t->hour < 19 => 'petang',
        default => 'malam',
    };
}

function bila(Carbon $t): string
{
    return match (true) {
        $t->isToday() => __('Today'),
        $t->isYesterday() => __('Yesterday'),
        default => tarikh($t),
    }.', '.jam($t);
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
