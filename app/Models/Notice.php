<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** Hantar sekali sahaja untuk setiap kunci $dedupe. */
    public static function tell(int $userId, string $text, ?string $url = null, ?string $dedupe = null): bool
    {
        $n = ['user_id' => $userId, 'text' => $text, 'url' => $url, 'dedupe' => $dedupe, 'created_at' => now(), 'updated_at' => now()];

        return static::query()->insertOrIgnore($n) > 0;
    }
}
