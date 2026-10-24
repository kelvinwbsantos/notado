<?php

use App\Http\Resources\ContributionResource;
use App\Jira\JiraClient;
use App\Jira\JiraException;
use App\Models\Contribution;
use App\Models\JiraConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['services.jira.client_id' => 'client-id', 'services.jira.client_secret' => 'client-secret']);

    $this->admin = User::factory()->create();
    $this->admin->forceFill(['is_admin' => true])->save();
});

function fakeAtlassian(array $sites = [['id' => 'cloud-1', 'name' => 'acme', 'url' => 'https://acme.atlassian.net', 'scopes' => ['read:jira-work', 'read:jira-user']]]): void
{
    Http::fake([
        'auth.atlassian.com/oauth/token' => Http::response(['access_token' => 'new-access', 'refresh_token' => 'new-refresh', 'expires_in' => 3600]),
        'api.atlassian.com/oauth/token/accessible-resources' => Http::response($sites),
        'api.atlassian.com/ex/jira/*/rest/api/3/myself' => Http::response(['displayName' => 'Conta da Integração']),
    ]);
}

test('only administrators manage the jira connection', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.jira-connection.show'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.jira-connection.show'))->assertOk();
});

test('the page shows the callback url to register while the app is not configured', function () {
    config(['services.jira.client_id' => null]);

    $this->actingAs($this->admin)
        ->get(route('admin.jira-connection.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/jira-connection')
            ->where('appConfigured', false)
            ->where('callbackUrl', route('admin.jira-connection.callback'))
            ->where('connection', null));
});

test('connecting sends the admin to atlassian with a state bound to the session', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.jira-connection.connect'));

    $location = $response->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($location)->toStartWith('https://auth.atlassian.com/authorize?')
        ->and($query)->toMatchArray([
            'audience' => 'api.atlassian.com',
            'client_id' => 'client-id',
            'scope' => 'read:jira-work read:jira-user offline_access',
            'redirect_uri' => route('admin.jira-connection.callback'),
            'response_type' => 'code',
            'prompt' => 'consent',
        ])
        ->and($query['state'])->toBe(session('jira_oauth_state'));
});

test('the callback rejects a state that did not start here', function () {
    fakeAtlassian();

    $this->actingAs($this->admin)
        ->withSession(['jira_oauth_state' => 'expected'])
        ->get(route('admin.jira-connection.callback', ['state' => 'forged', 'code' => 'abc']))
        ->assertRedirect(route('admin.jira-connection.show'))
        ->assertInertiaFlash('toast.type', 'error');

    expect(JiraConnection::count())->toBe(0);
    Http::assertNothingSent();
});

test('a successful callback stores the grant encrypted and picks the only site', function () {
    fakeAtlassian();

    $this->actingAs($this->admin)
        ->withSession(['jira_oauth_state' => 'state-1'])
        ->get(route('admin.jira-connection.callback', ['state' => 'state-1', 'code' => 'abc']))
        ->assertRedirect(route('admin.jira-connection.show'))
        ->assertInertiaFlash('toast.message', 'Conectado ao Jira acme.');

    $connection = JiraConnection::sole();

    expect($connection)
        ->cloud_id->toBe('cloud-1')
        ->site_url->toBe('https://acme.atlassian.net')
        ->account_name->toBe('Conta da Integração')
        ->connected_by_id->toBe($this->admin->id)
        ->access_token->toBe('new-access')
        ->refresh_token->toBe('new-refresh')
        ->and(DB::table('jira_connections')->value('refresh_token'))->not->toBe('new-refresh');

    Http::assertSent(fn ($request) => $request->url() === 'https://auth.atlassian.com/oauth/token'
        && $request['grant_type'] === 'authorization_code'
        && $request['code'] === 'abc'
        && $request['client_secret'] === 'client-secret');
});

test('with several sites the admin chooses one', function () {
    fakeAtlassian([
        ['id' => 'cloud-1', 'name' => 'acme', 'url' => 'https://acme.atlassian.net', 'scopes' => ['read:jira-work']],
        ['id' => 'cloud-2', 'name' => 'acme-labs', 'url' => 'https://acme-labs.atlassian.net', 'scopes' => ['read:jira-work']],
        ['id' => 'conf-1', 'name' => 'wiki', 'url' => 'https://acme.atlassian.net', 'scopes' => ['read:confluence-content.all']],
    ]);

    $this->actingAs($this->admin)
        ->withSession(['jira_oauth_state' => 'state-1'])
        ->get(route('admin.jira-connection.callback', ['state' => 'state-1', 'code' => 'abc']));

    expect(JiraConnection::sole()->cloud_id)->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('admin.jira-connection.show'))
        ->assertInertia(fn (Assert $page) => $page->has('connection.sites', 2));

    $this->actingAs($this->admin)
        ->post(route('admin.jira-connection.site'), ['site' => 'conf-1'])
        ->assertSessionHasErrors('site');

    $this->actingAs($this->admin)
        ->post(route('admin.jira-connection.site'), ['site' => 'cloud-2'])
        ->assertSessionHasNoErrors();

    expect(JiraConnection::sole())->cloud_id->toBe('cloud-2')->site_name->toBe('acme-labs');
});

test('an expired access token is refreshed and the rotated refresh token kept', function () {
    $connection = connectJira(['expires_at' => now()->subMinute()]);
    fakeAtlassian();

    app(JiraClient::class)->myself();

    expect($connection->fresh())
        ->access_token->toBe('new-access')
        ->refresh_token->toBe('new-refresh')
        ->and($connection->fresh()->expires_at->isFuture())->toBeTrue();

    Http::assertSent(fn ($request) => $request->url() === 'https://auth.atlassian.com/oauth/token'
        && $request['grant_type'] === 'refresh_token'
        && $request['refresh_token'] === 'refresh-token');
    Http::assertSent(fn ($request) => str_contains($request->url(), '/myself') && $request->hasHeader('Authorization', 'Bearer new-access'));
});

test('a rejected token is refreshed once and the call retried', function () {
    connectJira();
    Http::fake([
        'auth.atlassian.com/oauth/token' => Http::response(['access_token' => 'new-access', 'refresh_token' => 'new-refresh', 'expires_in' => 3600]),
        'api.atlassian.com/ex/jira/*/rest/api/3/myself' => Http::sequence()
            ->push([], 401)
            ->push(['displayName' => 'Conta da Integração']),
    ]);

    expect(app(JiraClient::class)->myself()['displayName'])->toBe('Conta da Integração');
});

test('a revoked grant asks the admin to reconnect', function () {
    $connection = connectJira(['expires_at' => now()->subMinute()]);
    Http::fake(['auth.atlassian.com/oauth/token' => Http::response(['error' => 'invalid_grant'], 403)]);

    expect(fn () => app(JiraClient::class)->myself())
        ->toThrow(JiraException::class, 'A autorização do Jira expirou ou foi revogada.');

    expect($connection->fresh()->error)->toContain('Reconecte')
        ->and(app(JiraClient::class)->isConfigured())->toBeFalse();
});

test('disconnecting removes the grant', function () {
    connectJira();

    $this->actingAs($this->admin)
        ->delete(route('admin.jira-connection.disconnect'))
        ->assertRedirect(route('admin.jira-connection.show'));

    expect(JiraConnection::count())->toBe(0);
});

test('issue links point to the connected site', function () {
    connectJira();
    $contribution = Contribution::factory()->create();

    $data = ContributionResource::make($contribution->load('issue'))->resolve();

    expect($data['issue']['url'])->toBe('https://acme.atlassian.net/browse/'.$contribution->issue->key);
});
