<?php

namespace App\Http\Controllers;

use App\Enums\Visibility;
use App\Http\Requests\StoreRecognitionRequest;
use App\Http\Resources\PersonResource;
use App\Http\Resources\TriggerResource;
use App\Models\CultureValue;
use App\Models\Recognition;
use App\Models\RecognitionTrigger;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RecognitionController extends Controller
{
    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $trigger = RecognitionTrigger::query()
            ->with(['user', 'contributions.issue', 'contributions.confirmedBy'])
            ->find($request->integer('trigger'));

        if ($trigger !== null && $user->cannot('update', $trigger)) {
            $trigger = null;
        }

        $people = User::query()
            ->whereKeyNot($user->id)
            ->orderByRaw('team_id = ? desc', [$user->team_id])
            ->orderBy('name')
            ->get();

        return Inertia::render('recognitions/create', [
            'people' => PersonResource::collection($people),
            'values' => CultureValue::orderBy('position')->get(['id', 'name']),
            'visibilities' => [
                ['value' => Visibility::Team->value, 'label' => 'Minha equipe'.($user->team ? ' · '.$user->team->name : '')],
                ['value' => Visibility::Company->value, 'label' => 'Toda a empresa'],
                ['value' => Visibility::Profile->value, 'label' => 'Perfil público do funcionário'],
                ['value' => Visibility::Private->value, 'label' => 'Privado · Apenas eu e a pessoa'],
            ],
            'recipientId' => $trigger->user_id ?? ($request->integer('recipient') ?: null),
            'trigger' => $trigger ? TriggerResource::make($trigger) : null,
        ]);
    }

    public function store(StoreRecognitionRequest $request): RedirectResponse
    {
        /** @var User $sender */
        $sender = $request->user();
        $visibility = $request->enum('visibility', Visibility::class) ?? Visibility::Team;

        DB::transaction(function () use ($request, $sender, $visibility) {
            $recognition = Recognition::create([
                'sender_id' => $sender->id,
                'recipient_id' => $request->integer('recipient_id'),
                'team_id' => $sender->team_id,
                'trigger_id' => $request->filled('trigger_id') ? $request->integer('trigger_id') : null,
                'title' => $request->string('title')->trim()->toString() ?: null,
                'message' => $request->string('message')->trim()->toString(),
                'visibility' => $visibility,
            ]);

            $recognition->values()->attach($request->collect('values')->map(fn ($id) => (int) $id));

            // Recognizing a person settles every open opportunity about them.
            if ($recognition->trigger_id !== null) {
                RecognitionTrigger::pending()
                    ->where('user_id', $recognition->recipient_id)
                    ->update(['resolved_at' => now()]);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $visibility === Visibility::Private
                ? 'Reconhecimento privado enviado. Visível apenas para você e a pessoa.'
                : '✦ Reconhecimento publicado no ambiente escolhido.',
        ]);

        return match ($visibility) {
            Visibility::Team => to_route('recognitions.team'),
            Visibility::Company => to_route('recognitions.company'),
            Visibility::Profile => to_route('people.show', $request->integer('recipient_id')),
            Visibility::Private => to_route('people.show', ['person' => $request->integer('recipient_id'), 'tab' => 'private']),
        };
    }
}
