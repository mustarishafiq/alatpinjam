<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Peti keluar: setiap peringatan WhatsApp dan e-mel, dengan status sebenar. */
class Outbox extends Model
{
    use BelongsToTeam;

    public const STATES = ['queued' => 'Menunggu', 'sending' => 'Menghantar', 'sent' => 'Dihantar', 'delivered' => 'Sampai', 'read' => 'Dibaca', 'failed' => 'Gagal'];

    public const KINDS = ['pulang' => 'Peringatan pulang', 'lewat' => 'Ringkasan lewat', 'minta' => 'Minta pulangkan', 'sedia' => 'Alat dah sedia', 'servis' => 'Perlu servis', 'ujian' => 'Ujian'];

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
