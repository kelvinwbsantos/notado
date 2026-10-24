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

class PersonController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $teamFilter = $request->query('team');

        $people = User::query()
            ->with('team')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->nameLike($search)
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($teamFilter === 'none', fn ($query) => $query->whereNull('team_id'))
            ->when(is_numeric($teamFilter), fn ($query) => $query->where('team_id', (int) $teamFilter))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/people', [
            'people' => $people->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'team_id' => $user->team_id,
                'job_title' => $user->job_title,
                'hired_on' => $user->hired_on?->toDateString(),
                'is_admin' => $user->is_admin,
                'jira_account_id' => $user->jira_account_id,
            ]),
            'teams' => Team::orderBy('name')->get(['id', 'name']),
            'filters' => ['search' => $search, 'team' => is_string($teamFilter) ? $teamFilter : 'all'],
        ]);
    }

    public function update(Request $request, User $person): RedirectResponse
    {
        $data = $request->validate([
            'team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')],
            'job_title' => ['nullable', 'string', 'max:120'],
            'hired_on' => ['nullable', 'date', 'before_or_equal:today'],
            'is_admin' => ['boolean'],
        ], [
            'hired_on.before_or_equal' => 'A data de admissão não pode estar no futuro.',
        ]);

        if ($person->is($request->user()) && ! $request->boolean('is_admin')) {
            return back()->withErrors(['is_admin' => 'Você não pode remover o seu próprio acesso de administração.']);
        }

        // Moving someone out of a team they manage leaves it without a manager.
        if ($person->team_id !== null && (int) ($data['team_id'] ?? 0) !== $person->team_id) {
            Team::where('manager_id', $person->id)->update(['manager_id' => null]);
        }

        $person->fill([
            'team_id' => $data['team_id'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'hired_on' => $data['hired_on'] ?? null,
        ]);
        $person->forceFill(['is_admin' => $request->boolean('is_admin')])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$person->name} atualizado."]);

        return back();
    }
}
