<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements HasLocalePreference
{
    use Notifiable;

    protected $guarded = ['id'];

    protected $attributes = ['active' => true, 'role' => 'staff', 'wa_on' => false, 'mail_on' => true];

    protected $hidden = ['password', 'pin', 'remember_token', 'invite_hash'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'pin' => 'hashed', 'active' => 'boolean', 'wa_on' => 'boolean', 'mail_on' => 'boolean', 'wa_stopped_at' => 'datetime', 'invite_expires_at' => 'datetime'];
    }

    public function preferredLocale(): string
    {
        return $this->locale ?? config('app.locale');
    }

    /** Untuk ayat yang orang ni akan baca, walaupun orang lain yang sedang guna app. */
    public function inOwnLanguage(\Closure $do): mixed
    {
        $now = app()->getLocale();
        app()->setLocale($this->preferredLocale());
        try {
            return $do();
        } finally {
            app()->setLocale($now);
        }
    }

    /** Model ini tiada skop automatik kerana log masuk berlaku sebelum syarikat diketahui. */
    public function scopeOurs(Builder $q): void
    {
        $q->where('team_id', app(Tenant::class)->id ?? 0);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return static::ours()->whereKey($value)->firstOrFail();
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function openLoans(): HasMany
    {
        return $this->hasMany(Loan::class)->whereNull('returned_at')->orderBy('due_on');
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class)->latest('id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Pautan sekali guna untuk tetapkan e-mel dan kata laluan. */
    public function newInvite(): string
    {
        $token = Str::random(40);
        $this->forceFill(['invite_hash' => hash('sha256', $token), 'invite_expires_at' => now()->addDays(7)])->save();

        return route('invite', $token);
    }

    public function initials(): string
    {
        return Str::of($this->name)->squish()->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('');
    }

    /** Nombor dalam format wa.me, contohnya 60123456789. */
    public function waNumber(): ?string
    {
        $n = preg_replace('/\D/', '', (string) $this->phone);
        if ($n === '') {
            return null;
        }

        return str_starts_with($n, '0') ? '6'.$n : $n;
    }
}
