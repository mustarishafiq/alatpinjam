<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Item extends Model
{
    use BelongsToTeam;

    public const ICONS = ['hammer' => 'Hammer', 'drill' => 'Drill', 'grinder' => 'Grinder', 'spanar' => 'Spanar', 'gergaji' => 'Gergaji', 'pita' => 'Pita ukur', 'genset' => 'Genset', 'tangga' => 'Tangga'];

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'ready'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'seen_at' => 'datetime'];
    }

    public function home(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'home_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function openLoan(): HasOne
    {
        return $this->hasOne(Loan::class)->whereNull('returned_at');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->where('status', 'active')->whereDate('ends_on', '>=', today())->orderBy('starts_on');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest('id');
    }

    public function scopeInUse(Builder $q): void
    {
        $q->where('status', '!=', 'retired');
    }

    public function scopeFree(Builder $q): void
    {
        $q->where('status', 'ready')->whereDoesntHave('openLoan');
    }

    public function scopeSearch(Builder $q, ?string $s): void
    {
        $s = trim((string) $s);
        if ($s === '') {
            return;
        }
        // Tanda ! dipakai sebagai escape sebab maksudnya sama dalam SQLite, MySQL dan PostgreSQL.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::lower($s)).'%';
        $has = fn ($q, $col) => $q->whereRaw("lower($col) like ? escape '!'", [$like]);
        $q->where(fn ($q) => $q
            ->where(fn ($q) => $has($q, 'items.name'))
            ->orWhere(fn ($q) => $has($q, 'items.code'))
            ->orWhereHas('openLoan.user', fn ($q) => $has($q, 'users.name'))
            ->orWhereHas('location', fn ($q) => $has($q, 'locations.name')));
    }

    /** lewat, dipinjam, ada, dibaiki, simpan */
    public function state(): string
    {
        return match (true) {
            $this->openLoan !== null => $this->openLoan->isLate() ? 'lewat' : 'dipinjam',
            $this->status === 'repair' => 'dibaiki',
            $this->status === 'retired' => 'simpan',
            default => 'ada',
        };
    }

    public function place(): string
    {
        $name = $this->location?->name ?? 'Lokasi belum direkod';

        return $this->shelf && ! $this->openLoan && $this->location_id === $this->home_id ? "$name, {$this->shelf}" : $name;
    }

    /** @return array{0: float, 1: float}|null */
    public function point(): ?array
    {
        if ($this->lat !== null && $this->lng !== null) {
            return [$this->lat, $this->lng];
        }
        $l = $this->location;

        return $l && $l->lat !== null && $l->lng !== null ? [$l->lat, $l->lng] : null;
    }

    public static function prefix(string $name): string
    {
        return Str::of(Str::ascii($name))->upper()->replaceMatches('/[^A-Z0-9]/', '')->substr(0, 3)->toString() ?: 'ALT';
    }

    public static function nextCode(string $name): string
    {
        $prefix = static::prefix($name);
        $last = static::where('code', 'like', $prefix.'-%')->pluck('code')
            ->map(fn ($c) => (int) substr($c, strlen($prefix) + 1))->max() ?? 0;

        return sprintf('%s-%03d', $prefix, $last + 1);
    }
}
