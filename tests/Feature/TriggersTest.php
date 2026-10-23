<?php

use App\Enums\TriggerRule;
use App\Models\Recognition;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->team = Team::factory()->create(['name' => 'Produto']);
    $this->manager = User::factory()->create(['team_id' => $this->team->id]);
    $this->team->update(['manager_id' => $this->manager->id]);
});

function teammate(?int $daysSinceRecognition): User
{
    $person = User::factory()->create(['team_id' => test()->team->id]);

    if ($daysSinceRecognition !== null) {
        $recognition = Recognition::factory()->create(['recipient_id' => $person->id]);
        $recognition->forceFill(['created_at' => now()->subDays($daysSinceRecognition)])->save();
    }

    return $person;
}

function queueIds(): array
{
    $ids = [];

    test()->actingAs(test()->manager)
        ->get(route('triggers.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$ids) {
            $ids = collect($page->toArray()['props']['queue'])->pluck('person.id')->all();
        });

    return $ids;
}

test('only managers can open the trigger queue', function () {
    $this->actingAs(teammate(null))->get(route('triggers.index'))->assertForbidden();
});

test('the queue puts the longest unrecognized people first and deferred people last', function () {
    $recent = teammate(5);
    $never = teammate(null);
    $deferred = teammate(null);
    $old = teammate(40);

    foreach ([$recent, $never, $deferred, $old] as $person) {
        RecognitionTrigger::factory()->create(['user_id' => $person->id]);
    }
    $deferred->recognitionTriggers()->update(['deferred_at' => now()]);

    expect(queueIds())->toBe([$never->id, $old->id, $recent->id, $deferred->id]);
});

test('the queue ignores resolved triggers and other teams', function () {
    $settled = teammate(null);
    RecognitionTrigger::factory()->resolved()->create(['user_id' => $settled->id]);
    RecognitionTrigger::factory()->create(['user_id' => User::factory()->create()->id]);

    expect(queueIds())->toBe([]);
});

test('each person shows their open triggers with the unrecognized rule first', function () {
    $person = teammate(66);
    RecognitionTrigger::factory()->create(['user_id' => $person->id, 'rule' => TriggerRule::Review]);
    RecognitionTrigger::factory()->create(['user_id' => $person->id, 'rule' => TriggerRule::UnrecognizedContribution]);

    $this->actingAs($this->manager)
        ->get(route('triggers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('triggers/index')
            ->where('team.name', 'Produto')
            ->has('queue', 1)
            ->where('queue.0.days_without_recognition', 66)
            ->has('queue.0.triggers', 2)
            ->where('queue.0.triggers.0.tag', '66 dias sem reconhecimento')
            ->where('queue.0.triggers.1.tag', 'Revisão recente')
            ->has('company')
            ->has('teams', 1));
});

test('"agora não" moves the person to the end of the queue', function () {
    $first = teammate(null);
    $second = teammate(10);
    RecognitionTrigger::factory()->create(['user_id' => $first->id]);
    RecognitionTrigger::factory()->create(['user_id' => $second->id]);

    $this->actingAs($this->manager)
        ->from(route('triggers.index'))
        ->post(route('triggers.defer', $first))
        ->assertRedirect(route('triggers.index'))
        ->assertInertiaFlash('toast.message', "{$first->name} foi para o fim da fila.");

    expect(queueIds())->toBe([$second->id, $first->id]);
});

test('only the person\'s manager can defer them', function () {
    $person = teammate(null);

    $this->actingAs(teammate(null))
        ->post(route('triggers.defer', $person))
        ->assertForbidden();
});

test('permissions are shared with the frontend', function () {
    $this->actingAs($this->manager)
        ->get(route('recognitions.team'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can.manageTeam', true)
            ->where('auth.can.viewLeadership', true));

    $this->actingAs(teammate(null))
        ->get(route('recognitions.team'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can.manageTeam', false));
});
