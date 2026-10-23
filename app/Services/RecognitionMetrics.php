<?php

namespace App\Services;

use App\Models\CultureValue;
use App\Models\Recognition;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Recognition health indicators for a period: coverage, latency between a
 * contribution and its recognition, concentration, origin and values.
 */
class RecognitionMetrics
{
    /** @var Collection<int, Recognition>|null */
    private ?Collection $recognitions = null;

    public function __construct(
        public readonly CarbonInterface $from,
        public readonly CarbonInterface $to,
    ) {}

    public static function currentMonth(): self
    {
        return new self(now()->startOfMonth(), now());
    }

    /**
     * @param  Collection<int, Team>  $teams
     * @return array<int, array{id: int, name: string, jira_project_key: string|null, members: int, recognized: int, unrecognized: int, messages: int, median_latency_days: float|null, peer_share: int|null}>
     */
    public function teams(Collection $teams): array
    {
        $memberCounts = User::query()
            ->whereIn('team_id', $teams->pluck('id'))
            ->selectRaw('team_id, count(*) as total')
            ->groupBy('team_id')
            ->pluck('total', 'team_id');

        return $teams->map(function (Team $team) use ($memberCounts) {
            $received = $this->recognitions()->filter(fn (Recognition $r) => $r->recipient->team_id === $team->id);
            $members = (int) ($memberCounts[$team->id] ?? 0);
            $recognized = $received->pluck('recipient_id')->unique()->count();

            return [
                'id' => $team->id,
                'name' => $team->name,
                'jira_project_key' => $team->jira_project_key,
                'members' => $members,
                'recognized' => $recognized,
                'unrecognized' => max(0, $members - $recognized),
                'messages' => $received->count(),
                'median_latency_days' => $this->medianLatency($received),
                'peer_share' => $this->peerShare($received),
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, Team>|null  $teams  Limit the summary to these teams.
     * @return array{members: int, recognized: int, messages: int, median_latency_days: float|null, concentration: int|null, peer_share: int|null, values_present: array<int, string>, values_missing: array<int, string>}
     */
    public function summary(?Collection $teams = null): array
    {
        $teamIds = $teams?->pluck('id');
        $received = $teamIds === null
            ? $this->recognitions()
            : $this->recognitions()->filter(fn (Recognition $r) => $teamIds->contains($r->recipient->team_id));

        $members = User::query()
            ->when($teamIds !== null, fn ($query) => $query->whereIn('team_id', $teamIds))
            ->count();

        $present = $received->flatMap(fn (Recognition $r) => $r->values->pluck('name'))->unique();
        $allValues = CultureValue::orderBy('position')->pluck('name');

        return [
            'members' => $members,
            'recognized' => $received->pluck('recipient_id')->unique()->count(),
            'messages' => $received->count(),
            'median_latency_days' => $this->medianLatency($received),
            'concentration' => $this->concentration($received),
            'peer_share' => $this->peerShare($received),
            'values_present' => $allValues->intersect($present)->values()->all(),
            'values_missing' => $allValues->diff($present)->values()->all(),
        ];
    }

    /**
     * @return Collection<int, Recognition>
     */
    private function recognitions(): Collection
    {
        return $this->recognitions ??= Recognition::query()
            ->whereBetween('created_at', [$this->from, $this->to])
            ->with(['recipient.team', 'values', 'trigger.contributions'])
            ->get();
    }

    /**
     * Median days between the earliest supporting contribution and the recognition.
     *
     * @param  Collection<int, Recognition>  $recognitions
     */
    private function medianLatency(Collection $recognitions): ?float
    {
        $latencies = $recognitions
            ->map(function (Recognition $recognition) {
                $occurredAt = $recognition->trigger?->contributions->min('occurred_at');

                return $occurredAt === null ? null : $occurredAt->diffInDays($recognition->created_at);
            })
            ->filter(fn ($days) => $days !== null);

        $median = $latencies->median();

        return $median === null ? null : round((float) $median, 1);
    }

    /**
     * Share of recognitions sent by peers rather than the recipient's manager.
     *
     * @param  Collection<int, Recognition>  $recognitions
     */
    private function peerShare(Collection $recognitions): ?int
    {
        if ($recognitions->isEmpty()) {
            return null;
        }

        $peers = $recognitions->filter(
            fn (Recognition $r) => $r->sender_id !== $r->recipient->team?->manager_id,
        );

        return (int) round($peers->count() / $recognitions->count() * 100);
    }

    /**
     * Share of recognitions that went to the ten most recognized people.
     *
     * @param  Collection<int, Recognition>  $recognitions
     */
    private function concentration(Collection $recognitions): ?int
    {
        if ($recognitions->isEmpty()) {
            return null;
        }

        $top = $recognitions->countBy('recipient_id')->sortDesc()->take(10)->sum();

        return (int) round($top / $recognitions->count() * 100);
    }
}
