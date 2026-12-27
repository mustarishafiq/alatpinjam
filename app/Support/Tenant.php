<?php

namespace App\Support;

/** Syarikat yang sedang dilayan dalam permintaan ini. */
class Tenant
{
    public ?int $id = null;

    /** Diisi bila skrin kaunter yang memanggil, bukan pengguna yang log masuk. */
    public ?string $kiosk = null;
}
