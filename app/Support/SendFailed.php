<?php

namespace App\Support;

/** $retry: selamat untuk dicuba lagi, sebab mesej pasti belum diterima. */
class SendFailed extends \RuntimeException
{
    public function __construct(string $why, public readonly bool $retry = false)
    {
        parent::__construct($why);
    }
}
