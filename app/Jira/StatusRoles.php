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
     * until the admin saves the team's mapping.
     */
    public static function for(Team $team, string $status): ?ContributionKind
    {
        $role = $team->jira_status_roles === null
            ? self::suggest($status)
            : ($team->jira_status_roles[$status] ?? null);

        return match ($role) {
            'review' => ContributionKind::Review,
            'test' => ContributionKind::Test,
            default => null,
        };
    }
}
