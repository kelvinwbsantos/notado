<?php

use App\Enums\TriggerRule;
use App\Models\Recognition;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use App\Services\OccasionTriggers;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->team = Team::factory()->create();
    $this->manager = User::factory()->create(['team_id' => $this->team->id, 'hired_on' => null]);
    $this->team->update(['manager_id' => $this->manager->id]);
});

function member(array $attributes = []): User
{
    return User::factory()->create(['team_id' => test()->team->id, 'hired_on' => null, ...$attributes]);
}

function generateOn(string $date): int
{
    test()->travelTo(Carbon::parse($date));

    return app(OccasionTriggers::class)->generate(now());
}

test('birthdays inside the lead window raise one trigger per date', function () {
    $ana = member(['name' => 'Ana Lima', 'birthday' => '10-25']);
    member(['birthday' => '12-01']);

    expect(generateOn('2026-10-20'))->toBe(1)
        ->and(generateOn('2026-10-21'))->toBe(0);

    $trigger = RecognitionTrigger::sole();
    expect($trigger)
        ->user_id->toBe($ana->id)
        ->rule->toBe(TriggerRule::Birthday)
        ->kind->toBeNull()
        ->title->toBe('Aniversário de Ana')
        ->and($trigger->due_on->toDateString())->toBe('2026-10-25');
});

test('occasions early in january are found at the end of december', function () {
    member(['birthday' => '01-02']);

    generateOn('2026-12-28');

    expect(RecognitionTrigger::sole()->due_on->toDateString())->toBe('2027-01-02');
});

test('february 29 birthdays are celebrated on the 28th in common years', function () {
    member(['birthday' => '02-29']);

    generateOn('2027-02-25');

    expect(RecognitionTrigger::sole()->due_on->toDateString())->toBe('2027-02-28');
});

test('work anniversaries count completed years', function () {
    member(['hired_on' => '2023-10-24']);
    member(['hired_on' => '2026-10-24']);

    generateOn('2026-10-22');

    $trigger = RecognitionTrigger::sole();
    expect($trigger->rule)->toBe(TriggerRule::WorkAnniversary)
        ->and($trigger->title)->toBe('3 anos de empresa')
        ->and($trigger->tag())->toBe('3 anos de empresa em 2 dias');
});

test('people without a team are skipped', function () {
    User::factory()->create(['team_id' => null, 'birthday' => '10-25']);

    expect(generateOn('2026-10-25'))->toBe(0);
});

test('occasion tags follow the date', function (string $today, string $tag) {
    member(['birthday' => '10-25']);
    generateOn('2026-10-20');
    $this->travelTo(Carbon::parse($today));

    expect(RecognitionTrigger::sole()->tag())->toBe($tag);
})->with([
    ['2026-10-20', 'Aniversário em 5 dias'],
    ['2026-10-24', 'Aniversário amanhã'],
    ['2026-10-25', 'Aniversário hoje'],
    ['2026-10-26', 'Aniversário foi ontem'],
    ['2026-10-27', 'Aniversário há 2 dias'],
]);

function managerQueue(): array
{
    $ids = [];

    test()->actingAs(test()->manager)
        ->get(route('triggers.index'))
        ->assertInertia(function (Assert $page) use (&$ids) {
            $ids = collect($page->toArray()['props']['queue'])->pluck('person.id')->all();
        });

    return $ids;
}

test('date-sensitive occasions jump to the front of the queue, nearest first', function () {
    $neverRecognized = member();
    RecognitionTrigger::factory()->create(['user_id' => $neverRecognized->id]);

    $birthdayLater = member(['birthday' => '10-27']);
    $anniversarySooner = member(['hired_on' => '2024-10-25']);
    $recognized = Recognition::factory()->create(['recipient_id' => $birthdayLater->id]);

    generateOn('2026-10-22');

    expect(managerQueue())->toBe([$anniversarySooner->id, $birthdayLater->id, $neverRecognized->id]);
});

test('the occasion is the headline even when the person has other triggers', function () {
    $person = member(['birthday' => '10-23']);
    RecognitionTrigger::factory()->create(['user_id' => $person->id, 'rule' => TriggerRule::UnrecognizedContribution]);
    generateOn('2026-10-22');

    $this->actingAs($this->manager)
        ->get(route('triggers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('queue.0.occasion_on', '2026-10-23')
            ->where('queue.0.triggers.0.rule', 'birthday')
            ->where('queue.0.triggers.0.date_sensitive', true)
            ->where('queue.0.triggers.0.tag', 'Aniversário amanhã')
            ->where('queue.0.triggers.1.rule', 'unrecognized_contribution'));
});

test('"agora não" still moves an occasion to the end of the queue', function () {
    $birthday = member(['birthday' => '10-23']);
    $other = member();
    RecognitionTrigger::factory()->create(['user_id' => $other->id]);
    generateOn('2026-10-22');

    $this->actingAs($this->manager)->post(route('triggers.defer', $birthday));

    expect(managerQueue())->toBe([$other->id, $birthday->id]);
});

test('occasions leave the queue after the grace period', function () {
    member(['birthday' => '10-20']);
    generateOn('2026-10-18');

    $this->travelTo(Carbon::parse('2026-10-22'));
    expect(managerQueue())->toHaveCount(1);

    $this->travelTo(Carbon::parse('2026-10-23'));
    expect(managerQueue())->toBe([]);
});

test('the leadership watchlist only lists contributions, not occasions', function () {
    $person = member(['birthday' => '10-23']);
    generateOn('2026-10-22');

    $this->actingAs($this->manager)
        ->get(route('leadership.index'))
        ->assertInertia(fn (Assert $page) => $page->where(
            'watchlist',
            fn ($rows) => collect($rows)->firstWhere('person.id', $person->id)['contribution'] === null,
        ));
});

test('the daily command generates occasion triggers', function () {
    member(['birthday' => now()->addDay()->format('m-d')]);

    $this->artisan('notado:occasion-triggers')
        ->expectsOutputToContain('1 gatilho(s) de data criado(s).')
        ->assertSuccessful();
});
