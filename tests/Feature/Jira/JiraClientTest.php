<?php

use App\Jira\JiraClient;
use App\Jira\JiraException;
use App\Jira\StatusRoles;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->jira = new JiraClient('https://acme.atlassian.net', 'bot@acme.com', 'token');
});

test('requests are authenticated with the account e-mail and api token', function () {
    Http::fake(['acme.atlassian.net/rest/api/3/myself' => Http::response(['displayName' => 'Notado Bot'])]);

    expect($this->jira->myself()['displayName'])->toBe('Notado Bot');

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Basic '.base64_encode('bot@acme.com:token')));
});

test('failures become messages an administrator can act on', function (int $status, string $message) {
    Http::fake(['*' => Http::response([], $status)]);

    expect(fn () => $this->jira->myself())->toThrow(JiraException::class, $message);
})->with([
    [401, 'O Jira recusou as credenciais. Confira JIRA_EMAIL e JIRA_API_TOKEN.'],
    [404, 'Recurso não encontrado no Jira.'],
]);

test('an unconfigured client never calls jira', function () {
    Http::fake();

    expect(fn () => (new JiraClient(null, null, null))->myself())
        ->toThrow(JiraException::class, 'O Jira ainda não está configurado.');

    Http::assertNothingSent();
});

test('search follows page tokens and stops when a token repeats', function () {
    Http::fakeSequence('acme.atlassian.net/rest/api/3/search/jql')
        ->push(['issues' => [['key' => 'PROD-1'], ['key' => 'PROD-2']], 'nextPageToken' => 'a'])
        ->push(['issues' => [['key' => 'PROD-3'], ['key' => 'PROD-4']], 'nextPageToken' => 'b'])
        ->push(['issues' => [['key' => 'PROD-5'], ['key' => 'PROD-6']], 'nextPageToken' => 'a'])
        ->push(['issues' => [['key' => 'NEVER']], 'nextPageToken' => null]);

    $issues = $this->jira->searchIssues('project = PROD', ['summary'], pageSize: 2);

    expect(array_column($issues, 'key'))->toBe(['PROD-1', 'PROD-2', 'PROD-3', 'PROD-4', 'PROD-5', 'PROD-6']);
});

test('search stops on a short page', function () {
    Http::fakeSequence('acme.atlassian.net/rest/api/3/search/jql')
        ->push(['issues' => [['key' => 'PROD-1']], 'nextPageToken' => 'loop']);

    expect($this->jira->searchIssues('project = PROD', ['summary'], pageSize: 2))->toHaveCount(1);
});

test('project statuses are deduplicated across issue types', function () {
    Http::fake(['acme.atlassian.net/rest/api/3/project/PROD/statuses' => Http::response([
        ['name' => 'Story', 'statuses' => [
            ['name' => 'Em andamento', 'statusCategory' => ['key' => 'indeterminate']],
            ['name' => 'Code Review', 'statusCategory' => ['key' => 'indeterminate']],
        ]],
        ['name' => 'Bug', 'statuses' => [
            ['name' => 'Code Review', 'statusCategory' => ['key' => 'indeterminate']],
            ['name' => 'Concluído', 'statusCategory' => ['key' => 'done']],
        ]],
    ])]);

    expect(array_column($this->jira->projectStatuses('PROD'), 'name'))->toBe(['Em andamento', 'Code Review', 'Concluído']);
});

test('assignable users skip apps and bots', function () {
    Http::fake(['acme.atlassian.net/rest/api/3/user/assignable/search*' => Http::response([
        ['accountId' => 'a1', 'displayName' => 'Ana Lima', 'emailAddress' => 'ana@acme.com', 'accountType' => 'atlassian'],
        ['accountId' => 'bot', 'displayName' => 'Automation', 'accountType' => 'app'],
        ['accountId' => 'p1', 'displayName' => 'Pedro', 'accountType' => 'atlassian'],
    ])]);

    expect($this->jira->assignableUsers('PROD'))->toBe([
        ['accountId' => 'a1', 'displayName' => 'Ana Lima', 'emailAddress' => 'ana@acme.com'],
        ['accountId' => 'p1', 'displayName' => 'Pedro', 'emailAddress' => null],
    ]);
});

test('status roles are guessed from common names', function (string $status, ?string $role) {
    expect(StatusRoles::suggest($status))->toBe($role);
})->with([
    ['Code Review', 'review'],
    ['Em revisão', 'review'],
    ['Aguardando aprovação', 'review'],
    ['QA', 'test'],
    ['Em teste', 'test'],
    ['Homologação', 'test'],
    ['Testing', 'test'],
    ['Em andamento', null],
    ['To Do', null],
]);
