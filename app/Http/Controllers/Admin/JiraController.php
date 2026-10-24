<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jira\JiraClient;
use App\Jira\JiraException;
use App\Jira\JiraSync;
use App\Jira\JiraUserLinker;
use App\Jira\StatusRoles;
use App\Models\Contribution;
use App\Models\JiraConnection;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JiraController extends Controller
{
    public function __construct(private readonly JiraClient $jira) {}

    public function show(Team $team): Response
    {
        $error = null;
        $account = null;
        $statuses = [];
        $jiraUsers = [];

        if (! $this->jira->isConfigured()) {
            $error = JiraConnection::current()->error ?? 'O Notado ainda não está conectado ao Jira. Conecte em Administração › Jira.';
        } elseif ($team->jira_project_key === null) {
            $error = 'Ligue a equipe a um projeto do Jira antes de configurar a integração.';
        } else {
            try {
                $account = JiraConnection::current()?->account_name;
                $statuses = $this->jira->projectStatuses($team->jira_project_key);
                $jiraUsers = $this->jira->assignableUsers($team->jira_project_key);
            } catch (JiraException $exception) {
                $error = $exception->getMessage();
            }
        }

        return Inertia::render('admin/jira', [
            'team' => [
                'id' => $team->id,
                'name' => $team->name,
                'jira_project_key' => $team->jira_project_key,
                'mapping_saved' => $team->jira_status_roles !== null,
                'synced_at' => $team->jira_synced_at?->toIso8601String(),
                'contributions' => Contribution::whereRelation('issue', 'team_id', $team->id)->count(),
            ],
            'webhookEnabled' => filled(config('services.jira.webhook_secret')),
            'connection' => [
                'site' => $this->jira->siteUrl(),
                'account' => $account,
                'error' => $error,
            ],
            'statuses' => array_map(fn (array $status) => [
                ...$status,
                'role' => StatusRoles::for($team, $status['id'], $status['name'])?->value,
            ], $statuses),
            'members' => $team->members()->orderBy('name')->get()->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'avatar' => $member->avatar,
                'jira_account_id' => $member->jira_account_id,
            ]),
            'jiraUsers' => $jiraUsers,
        ]);
    }

    public function updateStatuses(Request $request, Team $team): RedirectResponse
    {
        // Keyed by Jira status id.
        $data = $request->validate([
            'roles' => ['present', 'array'],
            'roles.*' => ['nullable', Rule::in(['review', 'test'])],
        ]);

        $team->update(['jira_status_roles' => array_filter($data['roles'])]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mapeamento de status salvo.']);

        return back();
    }

    public function linkPeople(Team $team, JiraUserLinker $linker): RedirectResponse
    {
        try {
            $result = $linker->link($team);
        } catch (JiraException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => match (true) {
            $result['unlinked'] === 0 => "{$result['linked']} pessoa(s) vinculada(s) pelo e-mail.",
            default => "{$result['linked']} vinculada(s) pelo e-mail. {$result['unlinked']} sem e-mail visível no Jira: vincule manualmente.",
        }]);

        return back();
    }

    public function sync(Team $team, JiraSync $sync): RedirectResponse
    {
        try {
            $result = $sync->team($team);
        } catch (JiraException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "{$result['issues']} issue(s) concluída(s) lida(s), {$result['contributions']} contribuição(ões) nova(s).",
        ]);

        return back();
    }

    public function linkPerson(Request $request, Team $team, User $person): RedirectResponse
    {
        abort_unless($person->team_id === $team->id, 404);

        $data = $request->validate([
            'jira_account_id' => ['nullable', 'string', 'max:128', Rule::unique('users')->ignore($person)],
        ], [
            'jira_account_id.unique' => 'Essa conta do Jira já está vinculada a outra pessoa.',
        ]);

        $person->forceFill(['jira_account_id' => $data['jira_account_id'] ?: null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Vínculo de {$person->name} atualizado."]);

        return back();
    }
}
