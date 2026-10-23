<?php

use App\Enums\Visibility;
use App\Models\Recognition;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->product = Team::factory()->create(['name' => 'Produto']);
    $this->operations = Team::factory()->create(['name' => 'Operações']);
    $this->viewer = User::factory()->create(['team_id' => $this->product->id]);
    $this->teammate = User::factory()->create(['team_id' => $this->product->id]);
    $this->outsider = User::factory()->create(['team_id' => $this->operations->id]);
});

function recognitionBetween(User $from, User $to, Visibility $visibility, string $message = 'Mensagem'): Recognition
{
    return Recognition::factory()->create([
        'sender_id' => $from->id,
        'recipient_id' => $to->id,
        'team_id' => $from->team_id,
        'visibility' => $visibility,
        'message' => $message,
    ]);
}

function feedIds(string $route, User $viewer, array $query = []): array
{
    $ids = [];

    test()->actingAs($viewer)
        ->get(route($route, $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$ids) {
            $ids = collect($page->toArray()['props']['recognitions']['data'])->pluck('id')->all();
        });

    return $ids;
}

test('the team feed shows team posts and company posts about teammates', function () {
    $teamPost = recognitionBetween($this->teammate, $this->viewer, Visibility::Team);
    $companyAboutTeammate = recognitionBetween($this->outsider, $this->teammate, Visibility::Company);
    $otherTeamPost = recognitionBetween($this->outsider, $this->outsider, Visibility::Team);
    $companyAboutOutsider = recognitionBetween($this->outsider, $this->outsider, Visibility::Company);
    recognitionBetween($this->teammate, $this->viewer, Visibility::Private);
    recognitionBetween($this->teammate, $this->viewer, Visibility::Profile);

    expect(feedIds('recognitions.team', $this->viewer))
        ->toEqualCanonicalizing([$teamPost->id, $companyAboutTeammate->id])
        ->not->toContain($otherTeamPost->id, $companyAboutOutsider->id);
});

test('the company feed shows company posts and posts shared with my team', function () {
    $teamPost = recognitionBetween($this->teammate, $this->viewer, Visibility::Team);
    $companyPost = recognitionBetween($this->outsider, $this->outsider, Visibility::Company);
    recognitionBetween($this->outsider, $this->outsider, Visibility::Team);
    recognitionBetween($this->outsider, $this->viewer, Visibility::Private);

    expect(feedIds('recognitions.company', $this->viewer))
        ->toEqualCanonicalizing([$teamPost->id, $companyPost->id]);
});

test('the feed can show only recognitions sent by me', function () {
    $mine = recognitionBetween($this->viewer, $this->teammate, Visibility::Team);
    recognitionBetween($this->teammate, $this->viewer, Visibility::Team);

    expect(feedIds('recognitions.team', $this->viewer, ['filter' => 'sent']))->toBe([$mine->id]);
});

test('the feed can be searched by message or person', function () {
    $match = recognitionBetween($this->teammate, $this->viewer, Visibility::Team, 'Obrigada pela investigação do incidente');
    recognitionBetween($this->teammate, $this->viewer, Visibility::Team, 'Outro assunto');

    expect(feedIds('recognitions.team', $this->viewer, ['search' => 'incidente']))->toBe([$match->id])
        ->and(feedIds('recognitions.team', $this->viewer, ['search' => $this->teammate->name]))->toHaveCount(2);
});

test('cards carry what the frontend needs', function () {
    $recognition = recognitionBetween($this->teammate, $this->viewer, Visibility::Team);
    $recognition->celebrants()->attach($this->viewer);

    $this->actingAs($this->viewer)
        ->get(route('recognitions.team'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('recognitions/team')
            ->where('teamName', 'Produto')
            ->where('filters', ['filter' => 'all', 'search' => ''])
            ->has('recognitions.data.0', fn (Assert $card) => $card
                ->where('id', $recognition->id)
                ->where('sender.name', $this->teammate->name)
                ->where('recipient.name', $this->viewer->name)
                ->where('visibility_label', 'Visível para a equipe')
                ->where('celebrations_count', 1)
                ->where('celebrated', true)
                ->where('can_celebrate', true)
                ->etc()));
});
