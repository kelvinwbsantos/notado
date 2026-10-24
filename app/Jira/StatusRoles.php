<?php

namespace App\Jira;

use App\Enums\ContributionKind;
use App\Models\Team;

/**
 * Which workflow statuses mean "review" or "test" for a team. Every team
 * names them differently, so the admin confirms a keyword-based guess.
 */
class StatusRoles
{
    private const KEYWORDS = [
        // Jira's Portuguese templates translate "In Review" as "Em análise".
        'review' => ['revis', 'review', 'análise', 'analise', 'aprova', 'approv', 'pull request', ' pr'],
        'test' => ['test', 'teste', 'qa', 'homolog', 'valida', 'verif', 'quality', 'qualidade', 'uat'],
    ];

    public static function suggest(string $status): ?string
    {
        $name = ' '.mb_strtolower($status);

        foreach (self::KEYWORDS as $role => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($name, $keyword)) {
                    return $role;
                }
            }
        }

        return null;
    }

    /**
     * The confirmed role for a status, falling back to the suggestion
     * until the admin saves the team's mapping. The mapping is keyed by
     * status id: the changelog keeps the name in the language used at the
     * time ("In Review" vs "Em análise"), and statuses can be renamed.
     */
    public static function for(Team $team, ?string $statusId, string $statusName): ?ContributionKind
    {
        $role = $team->jira_status_roles === null
            ? self::suggest($statusName)
            : ($team->jira_status_roles[(string) $statusId] ?? null);

        return match ($role) {
            'review' => ContributionKind::Review,
            'test' => ContributionKind::Test,
            default => null,
        };
    }
}
