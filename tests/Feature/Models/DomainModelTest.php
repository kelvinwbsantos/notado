<?php

use App\Enums\ContributionKind;
use App\Enums\TriggerRule;
use App\Enums\Visibility;
use App\Models\Contribution;
use App\Models\CultureValue;
use App\Models\JiraIssue;
use App\Models\Recognition;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;

test('a recognition links sender, recipient, values and celebrants', function () {
    $team = Team::factory()->create();
    [$sender, $recipient, $fan] = User::factory(3)->create(['team_id' => $team->id]);
    $value = CultureValue::factory()->create(['name' => 'Colaboração']);

    $recognition = Recognition::factory()->create([
        'sender_id' => $sender->id,
        'recipient_id' => $recipient->id,
        'team_id' => $team->id,
        'visibility' => Visibility::Company,
    ]);
    $recognition->values()->attach($value);
    $recognition->celebrants()->attach($fan);

    expect($recognition->fresh())
        ->visibility->toBe(Visibility::Company)
        ->sender->is($sender)->toBeTrue()
        ->recipient->is($recipient)->toBeTrue()
        ->values->pluck('name')->all()->toBe(['Colaboração'])
        ->celebrants->pluck('id')->all()->toBe([$fan->id]);

    expect($recipient->receivedRecognitions)->toHaveCount(1)
        ->and($sender->sentRecognitions)->toHaveCount(1);
});

test('a person can celebrate a recognition only once', function () {
    $recognition = Recognition::factory()->create();
    $fan = User::factory()->create();

    $recognition->celebrants()->attach($fan);
    $recognition->celebrants()->attach($fan);
})->throws(UniqueConstraintViolationException::class);

test('triggers are backed by jira contributions', function () {
    $issue = JiraIssue::factory()->create(['key' => 'PROD-142']);
    $contribution = Contribution::factory()->create([
        'jira_issue_id' => $issue->id,
        'kind' => ContributionKind::Test,
    ]);
    $trigger = RecognitionTrigger::factory()->create(['user_id' => $contribution->user_id]);
    $trigger->contributions()->attach($contribution);

    expect($trigger->contributions->first()->issue->key)->toBe('PROD-142')
        ->and($contribution->triggers->first()->is($trigger))->toBeTrue();
});

test('contribution external ids keep jira imports idempotent', function () {
    Contribution::factory()->create(['external_id' => 'jira:PROD-1:test:1']);
    Contribution::factory()->create(['external_id' => 'jira:PROD-1:test:1']);
})->throws(UniqueConstraintViolationException::class);

test('pending triggers exclude resolved ones', function () {
    RecognitionTrigger::factory()->create();
    RecognitionTrigger::factory()->resolved()->create();

    expect(RecognitionTrigger::pending()->count())->toBe(1);
});

test('trigger rules describe why someone deserves attention', function () {
    expect(TriggerRule::UnrecognizedContribution->tag(66))->toBe('66 dias sem reconhecimento')
        ->and(TriggerRule::UnrecognizedContribution->tag(null))->toBe('Ainda sem reconhecimento')
        ->and(TriggerRule::FirstDelivery->tag(0))->toBe('Primeira entrega')
        ->and(TriggerRule::ConfirmedHelp->reason())->toBe('Ajuda explicitamente registrada');
});

test('a team has a manager and members', function () {
    $manager = User::factory()->create();
    $team = Team::factory()->create(['manager_id' => $manager->id]);
    $manager->update(['team_id' => $team->id]);

    expect($manager->managedTeam->is($team))->toBeTrue()
        ->and($team->members->pluck('id')->all())->toBe([$manager->id]);
});

test('the demo seeder builds the prototype scenario', function () {
    $this->seed(DatabaseSeeder::class);

    $marina = User::where('email', 'marina@notado.test')->firstOrFail();

    expect($marina->managedTeam->name)->toBe('Produto')
        ->and($marina->managedTeam->members)->toHaveCount(12)
        ->and(CultureValue::count())->toBe(4)
        ->and(Recognition::doesntHave('values')->count())->toBe(0)
        ->and(RecognitionTrigger::pending()->contributionBased()->count())->toBe(6)
        ->and(User::where('name', 'Lucas Almeida')->first()->recognitionTriggers()->where('rule', TriggerRule::Birthday)->exists())->toBeTrue()
        ->and(User::where('name', 'Beatriz Nunes')->first()->recognitionTriggers()->where('rule', TriggerRule::WorkAnniversary)->exists())->toBeTrue()
        ->and(User::where('name', 'Ana Lima')->first()->recognitionTriggers->first()->contributions)->toHaveCount(2);
});
