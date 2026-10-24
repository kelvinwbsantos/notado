<?php

use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->forceFill(['is_admin' => true])->save();
});

test('only administrators reach the admin pages', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
    $this->actingAs($this->admin)->get(route($route))->assertOk();
})->with(['admin.teams.index', 'admin.people.index']);

test('administrators create teams linked to a jira project', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.teams.store'), ['name' => 'Produto', 'jira_project_key' => ' prod '])
        ->assertSessionHasNoErrors();

    expect(Team::sole())->name->toBe('Produto')->jira_project_key->toBe('PROD');
});

test('team names and jira projects are unique and well formed', function () {
    Team::factory()->create(['name' => 'Produto', 'jira_project_key' => 'PROD']);

    $this->actingAs($this->admin)
        ->post(route('admin.teams.store'), ['name' => 'Produto', 'jira_project_key' => 'PROD'])
        ->assertSessionHasErrors(['name', 'jira_project_key']);

    $this->actingAs($this->admin)
        ->post(route('admin.teams.store'), ['name' => 'Dados', 'jira_project_key' => 'data team'])
        ->assertSessionHasErrors(['jira_project_key' => 'Use a chave do projeto no Jira, por exemplo PROD.']);
});

test('the manager must be a member of the team', function () {
    $team = Team::factory()->create();
    $member = User::factory()->create(['team_id' => $team->id]);
    $outsider = User::factory()->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.teams.update', $team), ['name' => $team->name, 'manager_id' => $outsider->id])
        ->assertSessionHasErrors(['manager_id' => 'O gestor precisa fazer parte da equipe.']);

    $this->actingAs($this->admin)
        ->patch(route('admin.teams.update', $team), ['name' => $team->name, 'manager_id' => $member->id])
        ->assertSessionHasNoErrors();

    expect($team->fresh()->manager_id)->toBe($member->id);
});

test('administrators place people in teams and keep their hire date', function () {
    $team = Team::factory()->create();
    $person = User::factory()->create(['team_id' => null]);

    $this->actingAs($this->admin)
        ->patch(route('admin.people.update', $person), [
            'team_id' => $team->id,
            'job_title' => 'Analista de Qualidade',
            'hired_on' => '2023-10-24',
            'is_admin' => false,
        ])
        ->assertSessionHasNoErrors();

    expect($person->fresh())
        ->team_id->toBe($team->id)
        ->job_title->toBe('Analista de Qualidade')
        ->and($person->fresh()->hired_on->toDateString())->toBe('2023-10-24');
});

test('moving a manager out of their team clears the team manager', function () {
    $team = Team::factory()->create();
    $manager = User::factory()->create(['team_id' => $team->id]);
    $team->update(['manager_id' => $manager->id]);

    $this->actingAs($this->admin)
        ->patch(route('admin.people.update', $manager), ['team_id' => null, 'is_admin' => false]);

    expect($team->fresh()->manager_id)->toBeNull();
});

test('administrators cannot remove their own admin access', function () {
    $this->actingAs($this->admin)
        ->patch(route('admin.people.update', $this->admin), ['is_admin' => false])
        ->assertSessionHasErrors('is_admin');

    expect($this->admin->fresh()->is_admin)->toBeTrue();
});

test('the people list can be filtered by team', function () {
    $team = Team::factory()->create();
    User::factory()->create(['team_id' => $team->id, 'name' => 'Júlia Mendes']);
    User::factory()->create(['team_id' => null]);

    $this->actingAs($this->admin)
        ->get(route('admin.people.index', ['team' => $team->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/people')
            ->has('people.data', 1)
            ->where('people.data.0.name', 'Júlia Mendes'));

    $this->actingAs($this->admin)
        ->get(route('admin.people.index', ['search' => 'julia']))
        ->assertInertia(fn (Assert $page) => $page->has('people.data', 1));
});

test('profile updates cannot grant admin access', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'is_admin' => true,
    ]);

    expect($user->fresh()->is_admin)->toBeFalse();
});

test('make-admin promotes a person by e-mail', function () {
    $user = User::factory()->create(['email' => 'marina@acme.com']);

    $this->artisan('notado:make-admin', ['email' => 'marina@acme.com'])->assertSuccessful();
    $this->artisan('notado:make-admin', ['email' => 'nobody@acme.com'])->assertFailed();

    expect($user->fresh()->is_admin)->toBeTrue();
});
