<?php

namespace App\Enums;

enum PublicationState: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return __('enums.publication_state.'.$this->value);
    }
}
