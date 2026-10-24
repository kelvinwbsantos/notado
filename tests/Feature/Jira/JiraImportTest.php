<?php

use App\Enums\ContributionKind;
use App\Jira\JiraClient;
use App\Jira\JiraIssueImporter;
use App\Jira\JiraSync;
use App\Jobs\SyncJiraIssue;
use App\Models\Contribution;
use App\Models\JiraIssue;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    connectJira();
    config(['services.jira.webhook_secret' => 'webhook-secret']);

    $this->team = Team::factory()->create(['name' => 'Produto', 'jira_project_key' => 'PROD']);
    $this->pedro = User::factory()->create(['team_id' => $this->team->id, 'jira_account_id' => 'acc-pedro']);
    $this->ana = User::factory()->create(['team_id' => $this->team->id, 'jira_account_id' => 'acc-ana']);
    $this->beatriz = User::factory()->create(['team_id' => $this->team->id, 'jira_account_id' => 'acc-bia']);
});

function jiraIssue(string $category = 'done', string $key = 'PROD-142'): array
{
    return [
        'id' => '10142',
        'key' => $key,
        'fields' => [
            'summary' => 'Integração com o gateway de pagamento',
            'status' => ['name' => $category === 'done' ? 'Concluído' : 'QA', 'statusCategory' => ['key' => $category]],
            'assignee' => ['accountId' => 'acc-pedro'],
            'resolutiondate' => $category === 'done' ? '2026-10-23T15:00:00.000-0300' : null,
            'project' => ['key' => 'PROD'],
        ],
    ];
}

const STATUS_IDS = ['Em andamento' => '3', 'Code Review' => '10001', 'In Review' => '10001', 'QA' => '10002', 'Concluído' => '10003'];

function transition(string $author, string $from, string $to, string $at): array
{
    return [
        'author' => ['accountId' => $author],
        'created' => $at,
        'items' => [[
            'field' => 'status',
            'from' => STATUS_IDS[$from],
            'fromString' => $from,
            'to' => STATUS_IDS[$to],
            'toString' => $to,
        ]],
    ];
}

function fakeChangelog(): void
{
    Http::fake(['*/rest/api/3/issue/PROD-142/changelog*' => Http::response([
        'isLast' => true,
        'values' => [
            transition('acc-pedro', 'Em andamento', 'Code Review', '2026-10-21T10:00:00.000-0300'),
            transition('acc-ana', 'Code Review', 'QA', '2026-10-22T11:00:00.000-0300'),
            transition('acc-stranger', 'QA', 'Em andamento', '2026-10-22T12:00:00.000-0300'),
            transition('acc-bia', 'QA', 'Concluído', '2026-10-23T15:00:00.000-0300'),
            ['author' => ['accountId' => 'acc-ana'], 'created' => '2026-10-22T09:00:00.000-0300', 'items' => [['field' => 'assignee']]],
        ],
    ])]);
}

test('a finished issue becomes delivery, review and test contributions', function () {
    fakeChangelog();

    $created = app(JiraIssueImporter::class)->import($this->team, jiraIssue());

    expect($created)->toBe(3)
        ->and(JiraIssue::sole())->key->toBe('PROD-142')->team_id->toBe($this->team->id);

    $contributions = Contribution::orderBy('id')->get();

    expect($contributions->map(fn ($c) => [$c->user_id, $c->kind, $c->description])->all())->toBe([
        [$this->pedro->id, ContributionKind::Delivery, 'Responsável pela entrega'],
        [$this->ana->id, ContributionKind::Review, 'Revisou em “Code Review”'],
        [$this->beatriz->id, ContributionKind::Test, 'Testou em “QA”'],
    ])
        ->and($contributions[1]->occurred_at->equalTo(Carbon::parse('2026-10-22T11:00:00.000-0300')))->toBeTrue();
});

test('importing the same issue again creates nothing new', function () {
    fakeChangelog();
    $importer = app(JiraIssueImporter::class);

    $importer->import($this->team, jiraIssue());

    expect($importer->import($this->team, jiraIssue()))->toBe(0)
        ->and(Contribution::count())->toBe(3);
});

test('issues still in progress are recorded without contributions', function () {
    Http::fake();

    expect(app(JiraIssueImporter::class)->import($this->team, jiraIssue('indeterminate')))->toBe(0)
        ->and(JiraIssue::sole()->resolved_at)->toBeNull();

    Http::assertNothingSent();
});

test('the team\'s confirmed mapping replaces the keyword guess', function () {
    fakeChangelog();
    $this->team->update(['jira_status_roles' => ['10001' => 'review']]);

    app(JiraIssueImporter::class)->import($this->team, jiraIssue());

    expect(Contribution::pluck('kind')->all())->toBe([ContributionKind::Delivery, ContributionKind::Review]);
});

test('the mapping follows the status id even when the changelog name differs', function () {
    // The changelog keeps the name in the language of the time; the admin saw "Em análise".
    Http::fake(['*/rest/api/3/issue/PROD-142/changelog*' => Http::response([
        'isLast' => true,
        'values' => [transition('acc-ana', 'In Review', 'Concluído', '2026-10-22T11:00:00.000-0300')],
    ])]);
    $this->team->update(['jira_status_roles' => ['10001' => 'review']]);

    app(JiraIssueImporter::class)->import($this->team, jiraIssue());

    expect(Contribution::where('kind', ContributionKind::Review)->sole()->user_id)->toBe($this->ana->id);
});

test('sync asks for recently finished issues of the team\'s project', function () {
    $this->travelTo(Carbon::parse('2026-10-23 12:00'));
    Http::fake([
        '*/rest/api/3/search/jql' => Http::response(['issues' => [jiraIssue()]]),
        '*/changelog*' => Http::response(['isLast' => true, 'values' => []]),
    ]);

    $result = app(JiraSync::class)->team($this->team);

    expect($result)->toBe(['issues' => 1, 'contributions' => 1])
        ->and($this->team->fresh()->jira_synced_at->equalTo(now()))->toBeTrue();

    Http::assertSent(fn ($request) => str_contains($request->url(), 'search/jql')
        && $request['jql'] === 'project = "PROD" AND statusCategory = Done AND updated >= -43200m ORDER BY updated ASC');

    $this->travelTo(Carbon::parse('2026-10-23 12:10'));
    app(JiraSync::class)->team($this->team->fresh());

    Http::assertSent(fn ($request) => str_contains($request->url(), 'search/jql')
        && str_contains($request['jql'], 'updated >= -25m'));
});

test('the sync command reports each team', function () {
    Http::fake([
        '*/rest/api/3/search/jql' => Http::response(['issues' => []]),
    ]);

    $this->artisan('notado:jira-sync')
        ->expectsOutputToContain('Produto: 0 issue(s), 0 contribuição(ões) nova(s).')
        ->assertSuccessful();
});

test('administrators can sync a team on demand', function () {
    Http::fake(['*/rest/api/3/search/jql' => Http::response(['issues' => []])]);
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $this->actingAs($admin)
        ->post(route('admin.jira.sync', $this->team))
        ->assertInertiaFlash('toast.type', 'success');
});

test('the webhook queues a fresh read of the issue', function () {
    Queue::fake();

    $this->postJson('/webhooks/jira/webhook-secret', [
        'webhookEvent' => 'jira:issue_updated',
        'issue' => ['key' => 'PROD-142', 'fields' => ['project' => ['key' => 'PROD']]],
    ])->assertAccepted();

    Queue::assertPushed(SyncJiraIssue::class, fn ($job) => $job->teamId === $this->team->id && $job->issueKey === 'PROD-142');
});

test('the webhook rejects a wrong secret or signature', function () {
    Queue::fake();
    $body = ['issue' => ['key' => 'PROD-142', 'fields' => ['project' => ['key' => 'PROD']]]];

    $this->postJson('/webhooks/jira/wrong', $body)->assertNotFound();

    $this->postJson('/webhooks/jira/webhook-secret', $body, ['X-Hub-Signature' => 'sha256=forged'])->assertUnauthorized();

    $signature = 'sha256='.hash_hmac('sha256', json_encode($body), 'webhook-secret');
    $this->postJson('/webhooks/jira/webhook-secret', $body, ['X-Hub-Signature' => $signature])->assertAccepted();

    Queue::assertPushed(SyncJiraIssue::class, 1);
});

test('the webhook is off until a secret is configured', function () {
    config(['services.jira.webhook_secret' => null]);

    $this->postJson('/webhooks/jira/anything', [])->assertNotFound();
});

test('issues from unknown projects are ignored', function () {
    Queue::fake();

    $this->postJson('/webhooks/jira/webhook-secret', [
        'issue' => ['key' => 'OTHER-1', 'fields' => ['project' => ['key' => 'OTHER']]],
    ])->assertAccepted();

    Queue::assertNothingPushed();
});

test('the queued job reads the issue from the api and imports it', function () {
    Http::fake([
        '*/rest/api/3/issue/PROD-142?*' => Http::response(jiraIssue()),
        '*/changelog*' => Http::response(['isLast' => true, 'values' => []]),
    ]);

    (new SyncJiraIssue($this->team->id, 'PROD-142'))->handle(app(JiraClient::class), app(JiraIssueImporter::class));

    expect(Contribution::sole()->kind)->toBe(ContributionKind::Delivery);
});
