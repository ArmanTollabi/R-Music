<?php

namespace App\Enums;

enum PlaylistVisibility: string
{
    case Private = 'private';
    case Public = 'public';

    public function label(): string
    {
        return __('enums.playlist_visibility.'.$this->value);
    }
}
