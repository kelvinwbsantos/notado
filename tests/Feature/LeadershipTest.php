<?php

use App\Models\Recognition;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->product = Team::factory()->create(['name' => 'Produto']);
    $this->operations = Team::factory()->create(['name' => 'Operações']);
    $this->leader = User::factory()->create(['team_id' => $this->product->id]);
    $this->product->update(['manager_id' => $this->leader->id]);
});

test('only leaders can open the leadership view', function () {
    $this->actingAs(User::factory()->create(['team_id' => $this->product->id]))
        ->get(route('leadership.index'))
        ->assertForbidden();
});

test('the view summarizes every team and can focus on one', function () {
    $recognized = User::factory()->create(['team_id' => $this->operations->id]);
    User::factory()->create(['team_id' => $this->operations->id]);
    Recognition::factory()->create(['recipient_id' => $recognized->id, 'sender_id' => $this->leader->id]);

    $this->actingAs($this->leader)
        ->get(route('leadership.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('leadership/index')
            ->where('selectedTeam', 'all')
            ->has('teamOptions', 2)
            ->has('teams', 2)
            ->where('summary.members', 3)
            ->where('summary.recognized', 1));

    $this->actingAs($this->leader)
        ->get(route('leadership.index', ['team' => $this->operations->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedTeam', (string) $this->operations->id)
            ->has('teams', 1)
            ->where('teams.0.name', 'Operações')
            ->where('teams.0.recognized', 1)
            ->where('teams.0.unrecognized', 1)
            ->where('summary.members', 2));
});

test('the watchlist shows people waiting the longest with a pending contribution first', function () {
    $recognizedThisMonth = User::factory()->create(['team_id' => $this->product->id]);
    Recognition::factory()->create(['recipient_id' => $recognizedThisMonth->id]);

    $waiting = User::factory()->create(['team_id' => $this->product->id]);
    $old = Recognition::factory()->create(['recipient_id' => $waiting->id]);
    $old->forceFill(['created_at' => now()->subDays(66)])->save();
    RecognitionTrigger::factory()->create(['user_id' => $waiting->id, 'title' => 'Teste que evitou um erro']);

    $neverWithoutFacts = User::factory()->create(['team_id' => $this->product->id]);

    $this->actingAs($this->leader)
        ->get(route('leadership.index', ['team' => $this->product->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('watchlist.0.person.id', $waiting->id)
            ->where('watchlist.0.contribution', 'Teste que evitou um erro')
            ->where('watchlist.0.days_without_recognition', 66)
            ->where('watchlist', fn ($rows) => ! collect($rows)->pluck('person.id')->contains($recognizedThisMonth->id)
                && collect($rows)->pluck('person.id')->contains($neverWithoutFacts->id)));
});
