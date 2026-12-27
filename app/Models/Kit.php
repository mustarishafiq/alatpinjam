<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Beberapa alat yang selalu dibawa bersama. */
class Kit extends Model
{
    use BelongsToTeam;

    protected $guarded = ['id'];

    /** Alat yang dah disimpan tak ditunjuk, tapi kembali sendiri kalau dipakai semula. */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)->where('items.status', '!=', 'retired')->orderBy('items.name')->orderBy('items.code');
    }

    public function openLoans(): HasMany
    {
        return $this->hasMany(Loan::class)->whereNull('returned_at')->orderBy('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->where('status', 'active')->whereDate('ends_on', '>=', today())->orderBy('starts_on')->orderBy('id');
    }

    /** Perlukan items.openLoan dimuatkan. */
    public function ready(): int
    {
        return $this->items->filter(fn ($i) => $i->state() === 'ada')->count();
    }

    public function readyText(): string
    {
        $n = $this->items->count();
        $ok = $this->ready();

        return match (true) {
            $n === 0 => __('No tools yet'),
            $ok === $n => trans_choice('Complete, :n tool|Complete, :n tools', $n, ['n' => $n]),
            $ok === 0 => trans_choice('None available, :n tool|None available, :n tools', $n, ['n' => $n]),
            default => __(':ok of :n tools available', ['ok' => $ok, 'n' => $n]),
        };
    }

    public function url(): string
    {
        return route('tag', $this->tag);
    }
}
