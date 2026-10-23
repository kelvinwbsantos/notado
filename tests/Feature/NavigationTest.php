<?php

use App\Models\Team;
use App\Models\User;

dataset('pages', [
    'minha equipe' => ['recognitions.team', 'recognitions/team'],
    'na empresa' => ['recognitions.company', 'recognitions/company'],
    'reconhecer' => ['recognitions.create', 'recognitions/create'],
    'gatilhos' => ['triggers.index', 'triggers/index'],
    'liderança' => ['leadership.index', 'leadership/index'],
]);

test('guests are redirected to the login page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with('pages');

test('managers can visit each section', function (string $route, string $component) {
    $manager = User::factory()->create();
    Team::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($manager)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component($component));
})->with('pages');

test('home redirects to the team feed', function () {
    $this->get('/')->assertRedirect('/equipe');
});
