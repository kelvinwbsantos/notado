<?php

namespace App\Enums;

/**
 * The rule that turned a registered contribution into a recognition opportunity.
 */
enum TriggerRule: string
{
    case UnrecognizedContribution = 'unrecognized_contribution';
    case FirstDelivery = 'first_delivery';
    case ConfirmedHelp = 'confirmed_help';
    case TestContribution = 'test_contribution';
    case Review = 'review';

    /** Days without recognition after which a contribution needs attention. */
    public const ATTENTION_DAYS = 30;

    public function reason(): string
    {
        return match ($this) {
            self::UnrecognizedContribution => 'Contribuição registrada e mais de '.self::ATTENTION_DAYS.' dias sem reconhecimento',
            self::FirstDelivery => 'Primeira entrega registrada',
            self::ConfirmedHelp => 'Ajuda explicitamente registrada',
            self::TestContribution => 'Contribuição de teste registrada',
            self::Review => 'Revisão registrada',
        };
    }

    public function tag(?int $daysWithoutRecognition): string
    {
        return match ($this) {
            self::UnrecognizedContribution => $daysWithoutRecognition === null
                ? 'Ainda sem reconhecimento'
                : $daysWithoutRecognition.' dias sem reconhecimento',
            self::FirstDelivery => 'Primeira entrega',
            self::ConfirmedHelp => 'Ajuda confirmada',
            self::TestContribution => 'Teste concluído',
            self::Review => 'Revisão recente',
        };
    }
}
