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

    /**
     * Hantar sekali sahaja untuk setiap kunci $dedupe. Ayat ditulis dalam bahasa penerima.
     *
     * @param  \Closure(): string  $text
     */
    public static function tell(User $to, \Closure $text, ?string $url = null, ?string $dedupe = null): bool
    {
        $n = ['user_id' => $to->id, 'text' => $to->inOwnLanguage($text), 'url' => $url, 'dedupe' => $dedupe, 'created_at' => now(), 'updated_at' => now()];

        return static::query()->insertOrIgnore($n) > 0;
    }
}
