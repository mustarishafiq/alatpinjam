<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use BelongsToTeam;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /** Perlukan user dimuatkan. */
    public function says(): string
    {
        return $this->starts_on->eq($this->ends_on)
            ? __(':user booked :date', ['user' => $this->user->name, 'date' => tarikh($this->starts_on)])
            : __(':user booked :date to :date2', ['user' => $this->user->name, 'date' => tarikh($this->starts_on), 'date2' => tarikh($this->ends_on)]);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** Kosong kalau alat ditempah sendiri, atau setnya dah dipadam. */
    public function kit(): BelongsTo
    {
        return $this->belongsTo(Kit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
