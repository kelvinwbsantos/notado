<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecognitionResource;
use App\Models\CultureValue;
use App\Models\Recognition;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecognitionFeedController extends Controller
{
    public function team(Request $request): Response
    {
        return $this->feed($request, 'team');
    }

    public function company(Request $request): Response
    {
        return $this->feed($request, 'company');
    }

    /**
     * @param  'team'|'company'  $scope
     */
    private function feed(Request $request, string $scope): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filter = $request->query('filter') === 'sent' ? 'sent' : 'all';
        $search = trim($request->string('search')->toString());

        $query = Recognition::query()
            ->when($scope === 'team', fn ($query) => $query->inTeamFeed($user), fn ($query) => $query->inCompanyFeed($user))
            ->when($filter === 'sent', fn ($query) => $query->where('sender_id', $user->id))
            ->search($search)
            ->forCards($user);

        return Inertia::render("recognitions/{$scope}", [
            'recognitions' => Inertia::scroll(fn () => RecognitionResource::collection($query->paginate(10))),
            'filters' => ['filter' => $filter, 'search' => $search],
            'teamName' => $user->team?->name,
            'values' => CultureValue::orderBy('position')->pluck('name'),
        ]);
    }
}
