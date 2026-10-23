<?php

namespace App\Http\Controllers;

use App\Enums\Visibility;
use App\Http\Resources\ContributionResource;
use App\Http\Resources\PersonResource;
use App\Http\Resources\RecognitionResource;
use App\Models\Recognition;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonController extends Controller
{
    public function show(Request $request, User $person): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();
        $tab = $request->query('tab') === 'private' ? 'private' : 'public';
        $isSelf = $viewer->is($person);

        $recognitions = Recognition::query()
            ->where('recipient_id', $person->id)
            ->when(
                $tab === 'private',
                // Your own profile shows the private notes you received;
                // anyone else's shows only the ones you sent.
                fn ($query) => $query
                    ->where('visibility', Visibility::Private)
                    ->when(! $isSelf, fn ($query) => $query->where('sender_id', $viewer->id)),
                fn ($query) => $query
                    ->where('visibility', '!=', Visibility::Private)
                    ->visibleTo($viewer),
            )
            ->forCards($viewer);

        $contributions = $person->contributions()
            ->with(['issue', 'confirmedBy'])
            ->where('occurred_at', '>=', now()->subDays(90))
            ->latest('occurred_at')
            ->limit(10)
            ->get();

        return Inertia::render('people/show', [
            'person' => [
                ...PersonResource::make($person)->resolve($request),
                'team' => $person->team?->name,
                'jira_project_key' => $person->team?->jira_project_key,
            ],
            'isSelf' => $isSelf,
            'tab' => $tab,
            'recognitions' => Inertia::scroll(fn () => RecognitionResource::collection($recognitions->paginate(10))),
            'contributions' => ContributionResource::collection($contributions),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());

        $people = User::query()
            ->with('team')
            ->when($term !== '', fn ($query) => $query->nameLike($term))
            ->orderBy('name')
            ->limit(8)
            ->get();

        return response()->json($people->map(fn (User $user) => [
            ...PersonResource::make($user)->resolve($request),
            'team' => $user->team?->name,
        ]));
    }
}
