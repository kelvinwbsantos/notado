<?php

use App\Enums\Visibility;
use App\Models\Contribution;
use App\Models\Recognition;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->product = Team::factory()->create(['name' => 'Produto', 'jira_project_key' => 'PROD']);
    $this->viewer = User::factory()->create(['team_id' => $this->product->id]);
    $this->person = User::factory()->create(['team_id' => $this->product->id, 'name' => 'Júlia Mendes']);
    $this->outsider = User::factory()->create(['team_id' => Team::factory()->create()->id]);
});

function recognitionFor(User $recipient, User $sender, Visibility $visibility): Recognition
{
    return Recognition::factory()->create([
        'sender_id' => $sender->id,
        'recipient_id' => $recipient->id,
        'team_id' => $sender->team_id,
        'visibility' => $visibility,
    ]);
}

function profileIds(User $viewer, User $person, array $query = []): array
{
    $ids = [];

    test()->actingAs($viewer)
        ->get(route('people.show', ['person' => $person, ...$query]))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$ids) {
            $ids = collect($page->toArray()['props']['recognitions']['data'])->pluck('id')->all();
        });

    return $ids;
}

test('the profile shows the person and their registered contributions', function () {
    Contribution::factory()->create(['user_id' => $this->person->id]);
    Contribution::factory()->create(['user_id' => $this->person->id, 'occurred_at' => now()->subDays(120)]);

    $this->actingAs($this->viewer)
        ->get(route('people.show', $this->person))
        ->assertInertia(fn (Assert $page) => $page
            ->component('people/show')
            ->where('person.name', 'Júlia Mendes')
            ->where('person.team', 'Produto')
            ->where('person.jira_project_key', 'PROD')
            ->where('isSelf', false)
            ->where('tab', 'public')
            ->has('contributions', 1));
});

test('public history hides private posts and team posts outside the viewer\'s team', function () {
    $profile = recognitionFor($this->person, $this->viewer, Visibility::Profile);
    $team = recognitionFor($this->person, $this->viewer, Visibility::Team);
    recognitionFor($this->person, $this->viewer, Visibility::Private);

    expect(profileIds($this->viewer, $this->person))->toEqualCanonicalizing([$profile->id, $team->id])
        ->and(profileIds($this->outsider, $this->person))->toBe([$profile->id]);
});

test('the private tab shows only private notes the viewer sent', function () {
    $mine = recognitionFor($this->person, $this->viewer, Visibility::Private);
    recognitionFor($this->person, $this->outsider, Visibility::Private);

    expect(profileIds($this->viewer, $this->person, ['tab' => 'private']))->toBe([$mine->id]);
});

test('on your own profile the private tab shows notes you received', function () {
    $fromViewer = recognitionFor($this->person, $this->viewer, Visibility::Private);
    $fromOutsider = recognitionFor($this->person, $this->outsider, Visibility::Private);

    expect(profileIds($this->person, $this->person, ['tab' => 'private']))
        ->toEqualCanonicalizing([$fromViewer->id, $fromOutsider->id]);
});

test('people search ignores accents and case', function () {
    $this->actingAs($this->viewer)
        ->getJson(route('people.search', ['q' => 'JULIA']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.name', 'Júlia Mendes')
        ->assertJsonPath('0.team', 'Produto');
});

test('renaming a person keeps the search name in sync', function () {
    $this->person->update(['name' => 'Ana Lúcia']);

    expect($this->person->fresh()->search_name)->toBe('ana lucia');
});
