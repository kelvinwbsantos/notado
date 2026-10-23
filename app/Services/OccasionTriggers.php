<?php

namespace App\Services;

use App\Enums\TriggerRule;
use App\Models\RecognitionTrigger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Raises birthday and work anniversary triggers for occasions coming up
 * within the lead window. Safe to run repeatedly: one trigger per person,
 * rule and date.
 */
class OccasionTriggers
{
    /**
     * @return int How many triggers were created.
     */
    public function generate(CarbonInterface $today): int
    {
        $today = CarbonImmutable::parse($today)->startOfDay();
        $until = $today->addDays(RecognitionTrigger::LEAD_DAYS);
        $created = 0;

        $people = User::query()
            ->whereNotNull('team_id')
            ->where(fn ($query) => $query->whereNotNull('birthday')->orWhereNotNull('hired_on'))
            ->get();

        foreach ($people as $person) {
            if ($person->birthday !== null) {
                [$month, $day] = array_map('intval', explode('-', $person->birthday));
                $date = $this->nextOccurrence($month, $day, $today, $until);

                if ($date !== null && $this->raise($person, TriggerRule::Birthday, $date,
                    "Aniversário de {$this->firstName($person)}",
                    "{$this->firstName($person)} faz aniversário em {$date->format('d/m')}. Um bom momento para mostrar que a pessoa é notada.",
                )) {
                    $created++;
                }
            }

            if ($person->hired_on !== null) {
                $date = $this->nextOccurrence($person->hired_on->month, $person->hired_on->day, $today, $until);
                $years = $date === null ? 0 : $date->year - $person->hired_on->year;

                if ($date !== null && $years >= 1 && $this->raise($person, TriggerRule::WorkAnniversary, $date,
                    ($years === 1 ? '1 ano' : "{$years} anos").' de empresa',
                    "{$this->firstName($person)} completa ".($years === 1 ? '1 ano' : "{$years} anos")." de empresa em {$date->format('d/m')}. Reconheça a trajetória e o que mudou com essa pessoa no time.",
                )) {
                    $created++;
                }
            }
        }

        return $created;
    }

    /**
     * The next date with this month/day inside the window. February 29
     * falls on the 28th in common years.
     */
    private function nextOccurrence(int $month, int $day, CarbonImmutable $from, CarbonImmutable $until): ?CarbonImmutable
    {
        foreach ([$from->year, $from->year + 1] as $year) {
            $date = CarbonImmutable::create($year, $month, min($day, CarbonImmutable::create($year, $month, 1)->daysInMonth));

            if ($date !== null && $date->betweenIncluded($from, $until)) {
                return $date;
            }
        }

        return null;
    }

    private function raise(User $person, TriggerRule $rule, CarbonImmutable $date, string $title, string $summary): bool
    {
        // whereDate: the date cast stores a full timestamp on some drivers.
        $exists = RecognitionTrigger::query()
            ->where('user_id', $person->id)
            ->where('rule', $rule)
            ->whereDate('due_on', $date)
            ->exists();

        if ($exists) {
            return false;
        }

        RecognitionTrigger::create([
            'user_id' => $person->id,
            'rule' => $rule,
            'due_on' => $date,
            'title' => $title,
            'summary' => $summary,
        ]);

        return true;
    }

    private function firstName(User $person): string
    {
        return explode(' ', trim($person->name))[0];
    }
}
