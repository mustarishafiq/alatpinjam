<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use BelongsToTeam;

    public const KINDS = ['stor' => 'Store', 'site' => 'Site', 'bengkel' => 'Workshop'];

    protected $guarded = ['id'];

    protected $hidden = ['kiosk_token'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class)->where('status', '!=', 'retired');
    }
}
