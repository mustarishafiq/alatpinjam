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
            $n === 0 => 'Belum ada alat',
            $ok === $n => "Lengkap, $n alat",
            $ok === 0 => "Tak ada yang boleh diambil, $n alat",
            default => "$ok daripada $n alat ada",
        };
    }

    public function url(): string
    {
        return route('tag', $this->tag);
    }
}
