<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(): Response
    {
        $teams = Team::query()
            ->with(['manager', 'members' => fn ($query) => $query->orderBy('name')])
            ->withCount('members')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/teams', [
            'teams' => $teams->map(fn (Team $team) => [
                'id' => $team->id,
                'name' => $team->name,
                'jira_project_key' => $team->jira_project_key,
                'manager_id' => $team->manager_id,
                'manager' => $team->manager?->name,
                'members_count' => $team->getAttribute('members_count'),
                'members' => $team->members->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name]),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Team::create($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Equipe criada.']);

        return back();
    }

    public function update(Request $request, Team $team): RedirectResponse
    {
        $team->update($this->validated($request, $team));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Equipe atualizada.']);

        return back();
    }

    /**
     * @return array{name: string, jira_project_key: string|null, manager_id?: int|null}
     */
    private function validated(Request $request, ?Team $team = null): array
    {
        $request->merge(['jira_project_key' => strtoupper(trim($request->string('jira_project_key')->toString())) ?: null]);

        /** @var array{name: string, jira_project_key: string|null, manager_id?: int|null} */
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('teams')->ignore($team)],
            'jira_project_key' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z][A-Z0-9_]+$/', Rule::unique('teams')->ignore($team)],
            // The manager must already be a member of the team.
            'manager_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('team_id', $team?->id)],
        ], [
            'name.unique' => 'Já existe uma equipe com esse nome.',
            'jira_project_key.regex' => 'Use a chave do projeto no Jira, por exemplo PROD.',
            'jira_project_key.unique' => 'Esse projeto do Jira já está ligado a outra equipe.',
            'manager_id.exists' => 'O gestor precisa fazer parte da equipe.',
        ]);
    }
}
