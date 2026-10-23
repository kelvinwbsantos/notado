<?php

use App\Enums\Visibility;
use App\Models\Recognition;
use App\Models\Team;
use App\Models\User;

beforeEach(function () {
    $team = Team::factory()->create();
    $this->sender = User::factory()->create(['team_id' => $team->id]);
    $this->fan = User::factory()->create(['team_id' => $team->id]);
    $this->recognition = Recognition::factory()->create([
        'sender_id' => $this->sender->id,
        'team_id' => $team->id,
        'visibility' => Visibility::Team,
    ]);
});

test('a visible recognition can be celebrated once and undone', function () {
    $this->actingAs($this->fan);

    $this->postJson(route('recognitions.celebrations.store', $this->recognition))
        ->assertOk()
        ->assertExactJson(['celebrated' => true, 'celebrations_count' => 1]);

    $this->postJson(route('recognitions.celebrations.store', $this->recognition))
        ->assertJson(['celebrations_count' => 1]);

    $this->deleteJson(route('recognitions.celebrations.destroy', $this->recognition))
        ->assertOk()
        ->assertExactJson(['celebrated' => false, 'celebrations_count' => 0]);
});

test('senders cannot celebrate their own recognition', function () {
    $this->actingAs($this->sender)
        ->postJson(route('recognitions.celebrations.store', $this->recognition))
        ->assertForbidden();
});

test('people outside the audience cannot celebrate', function () {
    $this->recognition->update(['visibility' => Visibility::Private]);

    $this->actingAs($this->fan)
        ->postJson(route('recognitions.celebrations.store', $this->recognition))
        ->assertForbidden();

    $outsider = User::factory()->create();
    $this->recognition->update(['visibility' => Visibility::Team]);

    $this->actingAs($outsider)
        ->postJson(route('recognitions.celebrations.store', $this->recognition))
        ->assertForbidden();
});
