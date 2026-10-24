<?php

namespace App\Jira;

use App\Models\Team;
use App\Models\User;

/**
 * Links team members to their Jira accounts by e-mail, when Jira shares it
 * (it depends on each person's Atlassian profile visibility).
 */
class JiraUserLinker
{
    public function __construct(private readonly JiraClient $jira) {}

    /**
     * @return array{linked: int, unlinked: int}
     */
    public function link(Team $team): array
    {
        $byEmail = collect($this->jira->assignableUsers((string) $team->jira_project_key))
            ->filter(fn (array $user) => $user['emailAddress'] !== null)
            ->keyBy(fn (array $user) => mb_strtolower((string) $user['emailAddress']));

        $taken = User::whereNotNull('jira_account_id')->pluck('jira_account_id')->flip();
        $linked = 0;

        $members = $team->members()->whereNull('jira_account_id')->get();

        foreach ($members as $member) {
            $account = $byEmail->get(mb_strtolower($member->email));

            if ($account !== null && ! $taken->has($account['accountId'])) {
                $member->forceFill(['jira_account_id' => $account['accountId']])->save();
                $taken->put($account['accountId'], true);
                $linked++;
            }
        }

        return ['linked' => $linked, 'unlinked' => $members->count() - $linked];
    }
}
