<?php

namespace App\Http\Controllers;

use App\Enums\TriggerRule;
use App\Http\Resources\PersonResource;
use App\Http\Resources\TriggerResource;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use App\Services\RecognitionMetrics;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TriggerController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-team');

        /** @var User $manager */
        $manager = $request->user();
        /** @var Team $team */
        $team = $manager->managedTeam;
        $metrics = RecognitionMetrics::currentMonth();

        return Inertia::render('triggers/index', [
            'team' => ['name' => $team->name, 'jira_project_key' => $team->jira_project_key],
            'queue' => $this->queue($team, $manager),
            'company' => $metrics->summary(),
            'teams' => $metrics->teams(Team::orderBy('name')->get()),
            'period' => $metrics->from->locale('pt_BR')->translatedFormat('F \d\e Y'),
        ]);
    }

    /**
     * "Agora não": move the person to the end of the queue.
     */
    public function defer(Request $request, User $person): RedirectResponse
    {
        /** @var User $manager */
        $manager = $request->user();
        abort_unless($manager->manages($person), 403);

        $person->recognitionTriggers()->active()->update(['deferred_at' => now()]);

        Inertia::flash('toast', ['type' => 'info', 'message' => "{$person->name} foi para o fim da fila."]);

        return back();
    }

    /**
     * One entry per teammate with open opportunities. Upcoming occasions come
     * first, then people never or least recently recognized; deferred people
     * go last, oldest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private function queue(Team $team, User $manager): array
    {
        $people = User::query()
            ->where('team_id', $team->id)
            ->whereKeyNot($manager->id)
            ->whereHas('recognitionTriggers', fn ($query) => $query->active())
            ->with(['recognitionTriggers' => fn ($query) => $query
                ->active()
                ->with(['contributions.issue', 'contributions.confirmedBy'])
                ->latest()])
            ->withMax('receivedRecognitions', 'created_at')
            ->get();

        return $people
            ->map(function (User $person) {
                /** @var Collection<int, RecognitionTrigger> $triggers */
                $triggers = $person->recognitionTriggers
                    ->each(fn (RecognitionTrigger $trigger) => $trigger->setRelation('user', $person))
                    ->sortBy(fn (RecognitionTrigger $trigger) => [
                        $trigger->isDateSensitive() ? 0 : ($trigger->rule === TriggerRule::UnrecognizedContribution ? 1 : 2),
                        $trigger->due_on?->toDateString() ?? '',
                    ])
                    ->values();
                $deferredAt = $triggers->max('deferred_at');
                $occasion = $triggers->first(fn (RecognitionTrigger $trigger) => $trigger->isDateSensitive());

                return [
                    'person' => PersonResource::make($person)->resolve(),
                    'days_without_recognition' => $person->daysWithoutRecognition(),
                    'occasion_on' => $occasion?->due_on?->toDateString(),
                    'deferred' => $deferredAt !== null,
                    'deferred_at' => $deferredAt?->toIso8601String(),
                    'triggers' => TriggerResource::collection($triggers)->resolve(),
                ];
            })
            ->sort(function (array $a, array $b) {
                if ($a['deferred'] !== $b['deferred']) {
                    return $a['deferred'] <=> $b['deferred'];
                }

                if ($a['deferred']) {
                    return $a['deferred_at'] <=> $b['deferred_at'];
                }

                // Birthdays and work anniversaries come first, nearest date first.
                if (($a['occasion_on'] === null) !== ($b['occasion_on'] === null)) {
                    return $a['occasion_on'] === null ? 1 : -1;
                }

                if ($a['occasion_on'] !== null) {
                    return $a['occasion_on'] <=> $b['occasion_on'];
                }

                // Never recognized (null) ranks above any number of days.
                return ($b['days_without_recognition'] ?? PHP_INT_MAX) <=> ($a['days_without_recognition'] ?? PHP_INT_MAX);
            })
            ->values()
            ->all();
    }
}
