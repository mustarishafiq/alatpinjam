<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    use BelongsToTeam;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['taken_at' => 'datetime', 'due_on' => 'date', 'returned_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function scopeOpen(Builder $q): void
    {
        $q->whereNull('returned_at');
    }

    public function scopeLate(Builder $q): void
    {
        $q->whereNull('returned_at')->whereDate('due_on', '<', today());
    }

    public function isLate(): bool
    {
        return $this->returned_at === null && $this->due_on->lt(today());
    }

    public function dueText(): string
    {
        $d = (int) today()->diffInDays($this->due_on, false);

        return match (true) {
            $d < 0 => trans_choice(':abs day late|:abs days late', abs($d), ['abs' => abs($d)]),
            $d === 0 => __('Due today'),
            $d === 1 => __('Due tomorrow'),
            default => __('Due :date', ['date' => tarikh($this->due_on)]),
        };
    }
}
