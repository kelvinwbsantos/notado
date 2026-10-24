<?php

namespace App\Jira;

use App\Models\Team;

/**
 * Pulls recently finished issues of a team's project. Polling works for any
 * Jira Cloud site with just an API token, even without a public URL.
 */
class JiraSync
{
    /** First sync looks this far back. */
    public const INITIAL_DAYS = 30;

    /** Overlap between runs so nothing slips through clock drift or slow indexing. */
    private const OVERLAP_MINUTES = 15;

    public function __construct(
        private readonly JiraClient $jira,
        private readonly JiraIssueImporter $importer,
    ) {}

    /**
     * @return array{issues: int, contributions: int}
     */
    public function team(Team $team, ?int $days = null): array
    {
        if ($team->jira_project_key === null) {
            return ['issues' => 0, 'contributions' => 0];
        }

        $startedAt = now();
        $minutes = $days !== null || $team->jira_synced_at === null
            ? ($days ?? self::INITIAL_DAYS) * 24 * 60
            : (int) ceil($team->jira_synced_at->diffInMinutes($startedAt)) + self::OVERLAP_MINUTES;

        // Relative dates sidestep the timezone of the Jira account.
        $jql = sprintf('project = "%s" AND statusCategory = Done AND updated >= -%dm ORDER BY updated ASC', $team->jira_project_key, $minutes);

        $issues = $this->jira->searchIssues($jql, JiraIssueImporter::FIELDS);
        $contributions = 0;

        foreach ($issues as $issue) {
            $contributions += $this->importer->import($team, $issue);
        }

        $team->update(['jira_synced_at' => $startedAt]);

        return ['issues' => count($issues), 'contributions' => $contributions];
    }
}
