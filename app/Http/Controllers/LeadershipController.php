<?php

namespace App\Http\Controllers;

use App\Enums\TriggerRule;
use App\Http\Resources\PersonResource;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use App\Services\RecognitionMetrics;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LeadershipController extends Controller
{
    private const WATCHLIST_SIZE = 10;

    public function index(Request $request): Response
    {
        Gate::authorize('view-leadership');

        $allTeams = Team::orderBy('name')->get();
        $selected = $allTeams->firstWhere('id', $request->integer('team'));
        $teams = $selected ? $allTeams->where('id', $selected->id)->values() : $allTeams;
        $metrics = RecognitionMetrics::currentMonth();

        return Inertia::render('leadership/index', [
            'teamOptions' => $allTeams->map(fn (Team $team) => ['value' => (string) $team->id, 'label' => $team->name]),
            'selectedTeam' => $selected ? (string) $selected->id : 'all',
            'summary' => $metrics->summary($teams),
            'teams' => $metrics->teams($teams),
            'watchlist' => $this->watchlist($teams, $metrics),
            'period' => $metrics->from->locale('pt_BR')->translatedFormat('F \d\e Y'),
            'attentionDays' => TriggerRule::ATTENTION_DAYS,
        ]);
    }

    /**
     * People not recognized this month, longest-waiting first, with the
     * contribution that is still waiting to be seen.
     *
     * @param  Collection<int, Team>  $teams
     * @return array<int, array<string, mixed>>
     */
    private function watchlist(Collection $teams, RecognitionMetrics $metrics): array
    {
        $people = User::query()
            ->with(['team', 'recognitionTriggers' => fn ($query) => $query->active()->contributionBased()->latest()])
            ->whereIn('team_id', $teams->pluck('id'))
            ->whereDoesntHave('receivedRecognitions', fn ($query) => $query->where('created_at', '>=', $metrics->from))
            ->withMax('receivedRecognitions', 'created_at')
            ->get();

        return $people
            ->map(function (User $person) {
                /** @var RecognitionTrigger|null $trigger */
                $trigger = $person->recognitionTriggers->first();

                return [
                    'person' => PersonResource::make($person)->resolve(),
                    'team' => $person->team?->name,
                    'contribution' => $trigger?->title,
                    'days_without_recognition' => $person->daysWithoutRecognition(),
                ];
            })
            ->sortByDesc(fn (array $row) => [
                $row['contribution'] !== null,
                $row['days_without_recognition'] ?? PHP_INT_MAX,
            ])
            ->take(self::WATCHLIST_SIZE)
            ->values()
            ->all();
    }
}
