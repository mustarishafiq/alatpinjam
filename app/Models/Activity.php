<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Builder;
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

    /** Untuk suapan: alat yang diambil sebagai set muncul sekali sahaja. */
    public function scopeStories(Builder $q): void
    {
        $q->whereNull('lead_id');
    }

    /** Ayat selepas nama orang, contohnya "ambil Hammer ke Site A". */
    public function says(bool $single = false): string
    {
        $i = $this->kit_size && ! $single ? __(':kit (:kit_size tools)', ['kit' => $this->kit, 'kit_size' => $this->kit_size]) : $this->item->name.($single && $this->kit ? __(' with :kit', ['kit' => $this->kit]) : '');
        $l = $this->location?->name;

        return match ($this->type) {
            'taken' => __('took :i:x', ['i' => $i, 'x' => ($l ? __(' to :l', ['l' => $l]) : '')]),
            'returned' => __('returned :i:x', ['i' => $i, 'x' => ($l ? __(' to :l', ['l' => $l]) : '')]),
            'handed' => __('took over :i:x', ['i' => $i, 'x' => ($this->from ? __(' from :from', ['from' => $this->from->name]) : '')]),
            'moved' => __('updated the location of :i:x', ['i' => $i, 'x' => ($l ? __(' to :l', ['l' => $l]) : '')]),
            'broken' => __('reported :i as damaged', ['i' => $i]),
            'fixed' => __('confirmed :i is repaired', ['i' => $i]),
            'lost' => __('marked :i as lost', ['i' => $i]),
            'refound' => __('found :i again', ['i' => $i]),
            'serviced' => __('serviced :i', ['i' => $i]),
            default => $i,
        };
    }
}
