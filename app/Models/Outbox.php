<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Peti keluar: setiap peringatan WhatsApp dan e-mel, dengan status sebenar. */
class Outbox extends Model
{
    use BelongsToTeam;

    public const STATES = ['queued' => 'Waiting', 'sending' => 'Sending', 'sent' => 'Sent', 'delivered' => 'Delivered', 'read' => 'Read', 'failed' => 'Failed'];

    public const KINDS = ['pulang' => 'Return reminder', 'lewat' => 'Late summary', 'minta' => 'Return request', 'sedia' => 'Tool ready', 'servis' => 'Needs service', 'ujian' => 'Test'];

    /** Sebab gagal disimpan dalam English, dan diterjemah bila dibaca. */
    public function reason(): string
    {
        return preg_match('/^(.+) \(code (\d+)\)$/s', (string) $this->error, $m) ? __($m[1]).__(' (code :code)', ['code' => $m[2]]) : __((string) $this->error);
    }

    protected $table = 'outbox';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'next_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
