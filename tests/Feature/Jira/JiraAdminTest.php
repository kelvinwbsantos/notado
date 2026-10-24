<?php

use App\Jira\JiraClient;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['services.jira' => ['url' => 'https://acme.atlassian.net', 'email' => 'bot@acme.com', 'token' => 'token']]);

    $this->admin = User::factory()->create();
    $this->admin->forceFill(['is_admin' => true])->save();
    $this->team = Team::factory()->create(['name' => 'Produto', 'jira_project_key' => 'PROD']);
    $this->ana = User::factory()->create(['team_id' => $this->team->id, 'email' => 'ana@acme.com']);
    $this->pedro = User::factory()->create(['team_id' => $this->team->id, 'email' => 'pedro@acme.com']);

    Http::fake([
        '*/rest/api/3/myself' => Http::response(['displayName' => 'Notado Bot']),
        '*/rest/api/3/project/PROD/statuses' => Http::response([['statuses' => [
            ['name' => 'Em andamento', 'statusCategory' => ['key' => 'indeterminate']],
            ['name' => 'Code Review', 'statusCategory' => ['key' => 'indeterminate']],
            ['name' => 'QA', 'statusCategory' => ['key' => 'indeterminate']],
        ]]]),
        '*/rest/api/3/user/assignable/search*' => Http::response([
            ['accountId' => 'acc-ana', 'displayName' => 'Ana Lima', 'emailAddress' => 'ANA@acme.com', 'accountType' => 'atlassian'],
            ['accountId' => 'acc-pedro', 'displayName' => 'Pedro Clicks', 'accountType' => 'atlassian'],
        ]),
    ]);
});

test('the integration page shows the connection and suggested status roles', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.jira.show', $this->team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/jira')
            ->where('connection.account', 'Notado Bot')
            ->where('connection.error', null)
            ->where('team.mapping_saved', false)
            ->where('statuses', [
                ['name' => 'Em andamento', 'category' => 'indeterminate', 'role' => null],
                ['name' => 'Code Review', 'category' => 'indeterminate', 'role' => 'review'],
                ['name' => 'QA', 'category' => 'indeterminate', 'role' => 'test'],
            ])
            ->has('jiraUsers', 2)
            ->has('members', 2));
});

test('the page explains what is missing when jira is not configured', function () {
    config(['services.jira' => ['url' => null, 'email' => null, 'token' => null]]);
    app()->forgetInstance(JiraClient::class);

    $this->actingAs($this->admin)
        ->get(route('admin.jira.show', $this->team))
        ->assertInertia(fn (Assert $page) => $page
            ->where('connection.error', 'O Jira ainda não está configurado. Preencha JIRA_URL, JIRA_EMAIL e JIRA_API_TOKEN no .env.')
            ->where('statuses', []));
});

test('administrators confirm the status mapping', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.jira.statuses', $this->team), ['roles' => [
            'Em andamento' => null,
            'Code Review' => 'review',
            'QA' => 'test',
        ]])
        ->assertSessionHasNoErrors();

    expect($this->team->fresh()->jira_status_roles)->toBe(['Code Review' => 'review', 'QA' => 'test']);

    $this->actingAs($this->admin)
        ->put(route('admin.jira.statuses', $this->team), ['roles' => ['QA' => 'deploy']])
        ->assertSessionHasErrors('roles.QA');
});

test('people are linked by e-mail when jira shares it', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.jira.link', $this->team))
        ->assertInertiaFlash('toast.message', '1 vinculada(s) pelo e-mail. 1 sem e-mail visível no Jira: vincule manualmente.');

    expect($this->ana->fresh()->jira_account_id)->toBe('acc-ana')
        ->and($this->pedro->fresh()->jira_account_id)->toBeNull();
});

test('people can be linked manually, one jira account per person', function () {
    $this->actingAs($this->admin)
        ->patch(route('admin.jira.person', [$this->team, $this->pedro]), ['jira_account_id' => 'acc-pedro'])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->patch(route('admin.jira.person', [$this->team, $this->ana]), ['jira_account_id' => 'acc-pedro'])
        ->assertSessionHasErrors(['jira_account_id' => 'Essa conta do Jira já está vinculada a outra pessoa.']);

    expect($this->pedro->fresh()->jira_account_id)->toBe('acc-pedro');
});

test('only members of the team can be linked from its page', function () {
    $outsider = User::factory()->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.jira.person', [$this->team, $outsider]), ['jira_account_id' => 'x'])
        ->assertNotFound();
});
