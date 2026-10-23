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
    case Birthday = 'birthday';
    case WorkAnniversary = 'work_anniversary';

    /** Days without recognition after which a contribution needs attention. */
    public const ATTENTION_DAYS = 30;

    /**
     * Occasions tied to a date: they jump to the front of the queue while
     * the date is near and expire shortly after it.
     */
    public function isDateSensitive(): bool
    {
        return $this === self::Birthday || $this === self::WorkAnniversary;
    }

    public function reason(): string
    {
        return match ($this) {
            self::UnrecognizedContribution => 'Contribuição registrada e mais de '.self::ATTENTION_DAYS.' dias sem reconhecimento',
            self::FirstDelivery => 'Primeira entrega registrada',
            self::ConfirmedHelp => 'Ajuda explicitamente registrada',
            self::TestContribution => 'Contribuição de teste registrada',
            self::Review => 'Revisão registrada',
            self::Birthday => 'Aniversário informado pelo colaborador',
            self::WorkAnniversary => 'Aniversário de empresa pela data de admissão',
        };
    }

    /**
     * @param  int|null  $daysWithoutRecognition  For contribution rules.
     * @param  int  $daysUntil  For occasions: days until the date (negative once it passed).
     * @param  int|null  $years  For work anniversaries.
     */
    public function tag(?int $daysWithoutRecognition, int $daysUntil = 0, ?int $years = null): string
    {
        return match ($this) {
            self::UnrecognizedContribution => $daysWithoutRecognition === null
                ? 'Ainda sem reconhecimento'
                : $daysWithoutRecognition.' dias sem reconhecimento',
            self::FirstDelivery => 'Primeira entrega',
            self::ConfirmedHelp => 'Ajuda confirmada',
            self::TestContribution => 'Teste concluído',
            self::Review => 'Revisão recente',
            self::Birthday => 'Aniversário '.self::when($daysUntil),
            self::WorkAnniversary => ($years === 1 ? '1 ano' : "{$years} anos").' de empresa '.self::when($daysUntil),
        };
    }

    private static function when(int $daysUntil): string
    {
        return match (true) {
            $daysUntil === 0 => 'hoje',
            $daysUntil === 1 => 'amanhã',
            $daysUntil === -1 => 'foi ontem',
            $daysUntil > 1 => "em {$daysUntil} dias",
            default => 'há '.abs($daysUntil).' dias',
        };
    }
}
