<?php

namespace App\Enums;

use App\Support\Persian;

enum AudioQuality: int
{
    case Kbps128 = 128;
    case Kbps320 = 320;

    public function label(): string
    {
        return Persian::digits($this->value);
    }
}
