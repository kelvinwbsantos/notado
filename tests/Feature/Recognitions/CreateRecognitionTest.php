<?php

use App\Enums\Visibility;
use App\Models\Contribution;
use App\Models\CultureValue;
use App\Models\Recognition;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->team = Team::factory()->create(['name' => 'Produto']);
    $this->manager = User::factory()->create(['team_id' => $this->team->id]);
    $this->team->update(['manager_id' => $this->manager->id]);
    $this->member = User::factory()->create(['team_id' => $this->team->id]);
    $this->collaboration = CultureValue::factory()->create(['name' => 'Colaboração', 'position' => 0]);
    $this->quality = CultureValue::factory()->create(['name' => 'Qualidade', 'position' => 1]);
});

function validRecognition(array $overrides = []): array
{
    return [
        'recipient_id' => test()->member->id,
        'title' => 'Uma parceria que fez a diferença',
        'message' => 'Obrigada por assumir a investigação do incidente.',
        'values' => [test()->collaboration->id, test()->quality->id],
        'visibility' => Visibility::Team->value,
        ...$overrides,
    ];
}

test('the form lists people, values and visibility options', function () {
    $this->actingAs($this->manager)
        ->get(route('recognitions.create', ['recipient' => $this->member->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('recognitions/create')
            ->where('recipientId', $this->member->id)
            ->where('trigger', null)
            ->has('people', 1)
            ->where('people.0.id', $this->member->id)
            ->where('values.0.name', 'Colaboração')
            ->where('visibilities.0.label', 'Minha equipe · Produto'));
});

test('a manager opening a trigger sees its jira evidence', function () {
    $trigger = RecognitionTrigger::factory()->create(['user_id' => $this->member->id]);
    $trigger->contributions()->attach(Contribution::factory()->create(['user_id' => $this->member->id]));

    $this->actingAs($this->manager)
        ->get(route('recognitions.create', ['trigger' => $trigger->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('recipientId', $this->member->id)
            ->where('trigger.id', $trigger->id)
            ->has('trigger.contributions', 1));
});

test('other people cannot open someone else\'s trigger', function () {
    $trigger = RecognitionTrigger::factory()->create(['user_id' => $this->manager->id]);

    $this->actingAs($this->member)
        ->get(route('recognitions.create', ['trigger' => $trigger->id]))
        ->assertInertia(fn (Assert $page) => $page->where('trigger', null));
});

test('a recognition is published with its values', function () {
    $this->actingAs($this->manager)
        ->post(route('recognitions.store'), validRecognition())
        ->assertRedirect(route('recognitions.team'))
        ->assertInertiaFlash('toast.type', 'success');

    $recognition = Recognition::sole();

    expect($recognition)
        ->sender_id->toBe($this->manager->id)
        ->recipient_id->toBe($this->member->id)
        ->team_id->toBe($this->team->id)
        ->title->toBe('Uma parceria que fez a diferença')
        ->visibility->toBe(Visibility::Team)
        ->and($recognition->values->pluck('name')->all())->toBe(['Colaboração', 'Qualidade']);
});

test('company recognitions redirect to the company feed', function () {
    $this->actingAs($this->manager)
        ->post(route('recognitions.store'), validRecognition(['visibility' => 'company']))
        ->assertRedirect(route('recognitions.company'));
});

test('private and profile recognitions redirect to the person\'s profile', function () {
    $this->actingAs($this->manager)
        ->post(route('recognitions.store'), validRecognition(['visibility' => 'private']))
        ->assertRedirect(route('people.show', ['person' => $this->member->id, 'tab' => 'private']));

    $this->actingAs($this->manager)
        ->post(route('recognitions.store'), validRecognition(['visibility' => 'profile']))
        ->assertRedirect(route('people.show', $this->member->id));
});

test('recognitions are validated', function (array $overrides, string $field) {
    $this->actingAs($this->manager)
        ->post(route('recognitions.store'), validRecognition($overrides))
        ->assertSessionHasErrors($field);

    expect(Recognition::count())->toBe(0);
})->with([
    'short message' => [['message' => 'Valeu!'], 'message'],
    'no values' => [['values' => []], 'values'],
    'unknown value' => [['values' => [999]], 'values.0'],
    'unknown visibility' => [['visibility' => 'everyone'], 'visibility'],
    'long title' => [['title' => str_repeat('a', 101)], 'title'],
]);

test('nobody can recognize themselves', function () {
    $this->actingAs($this->member)
        ->post(route('recognitions.store'), validRecognition())
        ->assertSessionHasErrors(['recipient_id' => 'Você não pode reconhecer a si mesmo.']);
});

test('recognizing from a trigger settles the person\'s open opportunities', function () {
    [$trigger, $other] = RecognitionTrigger::factory(2)->create(['user_id' => $this->member->id]);
    $unrelated = RecognitionTrigger::factory()->create(['user_id' => User::factory()->create(['team_id' => $this->team->id])->id]);

    $this->actingAs($this->manager)
        ->post(route('recognitions.store'), validRecognition(['trigger_id' => $trigger->id]))
        ->assertSessionHasNoErrors();

    expect(Recognition::sole()->trigger_id)->toBe($trigger->id)
        ->and($trigger->fresh()->resolved_at)->not->toBeNull()
        ->and($other->fresh()->resolved_at)->not->toBeNull()
        ->and($unrelated->fresh()->resolved_at)->toBeNull();
});

test('a trigger must belong to the recipient and to the manager\'s team', function () {
    $foreign = RecognitionTrigger::factory()->create();
    $resolved = RecognitionTrigger::factory()->resolved()->create(['user_id' => $this->member->id]);

    $this->actingAs($this->manager)
        ->post(route('recognitions.store'), validRecognition(['trigger_id' => $foreign->id]))
        ->assertSessionHasErrors('trigger_id');

    $this->actingAs($this->manager)
        ->post(route('recognitions.store'), validRecognition(['trigger_id' => $resolved->id]))
        ->assertSessionHasErrors('trigger_id');
});
