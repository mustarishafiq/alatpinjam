<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Tag extends Model
{
    use BelongsToTeam;

    protected $guarded = ['id'];

    protected $attributes = ['ours' => true];

    protected function casts(): array
    {
        return ['ours' => 'boolean'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public static function freshValue(): string
    {
        return Str::lower(Str::random(14));
    }

    public function url(): string
    {
        return route('tag', $this->value);
    }
}
