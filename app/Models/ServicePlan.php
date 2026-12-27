<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu kerja servis berulang, ikut tarikh, ikut meter jam, atau mana yang sampai dulu. */
class ServicePlan extends Model
{
    use BelongsToTeam;

    public const UNITS = ['day' => 'days', 'week' => 'weeks', 'month' => 'months', 'year' => 'years'];

    public const SOON_DAYS = 7;

    protected $guarded = ['id'];

    protected $attributes = ['unit' => 'month', 'block' => false];

    protected function casts(): array
    {
        return ['last_on' => 'date', 'due_on' => 'date', 'told_on' => 'date', 'block' => 'boolean'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** Yang mungkin perlu perhatian. Jam disemak semula dalam stage(). */
    public function scopeNear(Builder $q): void
    {
        $q->where(fn ($q) => $q->whereDate('due_on', '<=', today()->addDays(self::SOON_DAYS))->orWhereNotNull('due_hours'));
    }

    /** Mula semula kiraan dari servis terakhir. */
    public function startFrom(CarbonInterface $on, ?int $hours): static
    {
        $next = $on->copy();
        $this->fill([
            'last_on' => $on, 'last_hours' => $hours,
            'due_on' => $this->every ? match ($this->unit) {
                'day' => $next->addDays($this->every),
                'week' => $next->addWeeks($this->every),
                'year' => $next->addYearsNoOverflow($this->every),
                default => $next->addMonthsNoOverflow($this->every),
            } : null,
            'due_hours' => $this->every_hours ? (int) $hours + $this->every_hours : null,
            'told' => null, 'told_on' => null,
        ]);

        return $this;
    }

    public function overdue(?int $meter): bool
    {
        return ($this->due_on && $this->due_on->lt(today())) || ($this->due_hours !== null && $meter !== null && $meter >= $this->due_hours);
    }

    /** due: perlu dibuat sekarang. soon: dah dekat. */
    public function stage(?int $meter): ?string
    {
        $left = $this->hoursLeft($meter);

        return match (true) {
            $this->overdue($meter), (bool) $this->due_on?->isToday() => 'due',
            $this->due_on && $this->due_on->lte(today()->addDays(self::SOON_DAYS)) => 'soon',
            $left !== null && $left <= max(5, (int) ceil($this->every_hours / 10)) => 'soon',
            default => null,
        };
    }

    public function hoursLeft(?int $meter): ?int
    {
        return $this->due_hours === null ? null : $this->due_hours - (int) $meter;
    }

    public function dueText(?int $meter): string
    {
        $h = $this->hoursLeft($meter);
        $d = $this->due_on ? (int) today()->diffInDays($this->due_on, false) : null;
        $late = array_filter([$d !== null && $d < 0 ? trans_choice(':abs day|:abs days', abs($d), ['abs' => abs($d)]) : null, $h !== null && $h < 0 ? trans_choice(':n hour|:n hours', number_format(-$h), ['n' => number_format(-$h)]) : null]);
        if ($late) {
            return __('Overdue by :implode', ['implode' => implode(__(' and '), $late)]);
        }
        if ($d === 0 || $h === 0) {
            return __('Service due now');
        }

        return __('Service due :n', ['n' => implode(__(' or '), array_filter([
            $d === null ? null : ($d === 1 ? __('tomorrow') : tarikh($this->due_on)), $h === null ? null : trans_choice(':n hour left|:n hours left', number_format($h), ['n' => number_format($h)]),
        ]))]);
    }

    public function everyText(): string
    {
        $n = $this->every;

        return __('Every :n', ['n' => implode(__(' or '), array_filter([
            $n ? trans_choice(['day' => 'day|:n days', 'week' => 'week|:n weeks', 'month' => 'month|:n months', 'year' => 'year|:n years'][$this->unit], $n, ['n' => $n]) : null, $this->every_hours ? trans_choice(':n hour|:n hours', number_format($this->every_hours), ['n' => number_format($this->every_hours)]) : null,
        ]))]);
    }
}
