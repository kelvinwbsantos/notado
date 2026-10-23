<?php

namespace App\Enums;

enum Visibility: string
{
    case Team = 'team';
    case Company = 'company';
    case Profile = 'profile';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Team => 'Visível para a equipe',
            self::Company => 'Visível para a empresa',
            self::Profile => 'No perfil do funcionário',
            self::Private => 'Privado · remetente e destinatário',
        };
    }
}
