<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    use BelongsToTeam;

    protected $guarded = ['id'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function by(): BelongsTo
    {
        return $this->belongsTo(User::class, 'by_user_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Ayat selepas nama orang, contohnya "ambil Hammer ke Site A". */
    public function says(): string
    {
        $i = $this->item->name;
        $l = $this->location?->name;

        return match ($this->type) {
            'taken' => "ambil $i".($l ? " ke $l" : ''),
            'returned' => "pulangkan $i".($l ? " ke $l" : ''),
            'handed' => "ambil alih $i".($this->from ? " daripada {$this->from->name}" : ''),
            'moved' => "kemas kini lokasi $i".($l ? " ke $l" : ''),
            'broken' => "lapor $i rosak",
            'fixed' => "sahkan $i dah siap dibaiki",
            'lost' => "tanda $i hilang",
            'refound' => "jumpa semula $i",
            'serviced' => "servis $i",
            default => $i,
        };
    }
}
