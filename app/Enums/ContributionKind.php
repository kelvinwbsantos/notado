<?php

namespace App\Enums;

enum ContributionKind: string
{
    case Delivery = 'delivery';
    case Review = 'review';
    case Test = 'test';
    case Help = 'help';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Entrega',
            self::Review => 'Revisão',
            self::Test => 'Teste',
            self::Help => 'Ajuda',
        };
    }
}
