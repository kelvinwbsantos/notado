<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jira\JiraClient;
use App\Jira\JiraException;
use App\Jira\JiraOAuth;
use App\Models\JiraConnection;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class JiraConnectionController extends Controller
{
    private const STATE_KEY = 'jira_oauth_state';

    public function __construct(private readonly JiraOAuth $oauth) {}

    public function show(): Response
    {
        $connection = JiraConnection::current();

        return Inertia::render('admin/jira-connection', [
            'appConfigured' => $this->oauth->isConfigured(),
            'callbackUrl' => $this->oauth->redirectUri(),
            'connection' => $connection ? [
                'site_name' => $connection->site_name,
                'site_url' => $connection->site_url,
                'account_name' => $connection->account_name,
                'connected_by' => $connection->connectedBy?->name,
                'connected_at' => $connection->created_at?->toIso8601String(),
                'error' => $connection->error,
                'sites' => $connection->cloud_id === null ? ($connection->available_sites ?? []) : [],
            ] : null,
            'teams' => Team::orderBy('name')->get()->map(fn (Team $team) => [
                'id' => $team->id,
                'name' => $team->name,
                'jira_project_key' => $team->jira_project_key,
                'synced_at' => $team->jira_synced_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * Send the admin to Atlassian's consent screen.
     */
    public function connect(Request $request): HttpResponse
    {
        if (! $this->oauth->isConfigured()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Preencha JIRA_CLIENT_ID e JIRA_CLIENT_SECRET no .env antes de conectar.']);

            return to_route('admin.jira-connection.show');
        }

        $state = Str::random(40);
        $request->session()->put(self::STATE_KEY, $state);

        // A full-page redirect: Inertia can't follow an external URL over XHR.
        return Inertia::location($this->oauth->authorizationUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expected = $request->session()->pull(self::STATE_KEY);
        $state = $request->query('state');

        if (! is_string($expected) || ! is_string($state) || ! hash_equals($expected, $state)) {
            return $this->fail('A autorização expirou ou não começou por aqui. Tente conectar de novo.');
        }

        $code = $request->query('code');

        if (! is_string($code)) {
            return $this->fail('A conexão com o Jira foi cancelada.');
        }

        try {
            $tokens = $this->oauth->exchangeCode($code);
            $sites = $this->oauth->accessibleSites($tokens['access_token']);
        } catch (JiraException $exception) {
            return $this->fail($exception->getMessage());
        }

        if ($sites === []) {
            return $this->fail('Nenhum site do Jira foi autorizado. Na tela da Atlassian, escolha o site da empresa.');
        }

        $connection = DB::transaction(function () use ($request, $tokens, $sites) {
            // One Jira site per installation: a new grant replaces the old one.
            JiraConnection::query()->delete();

            return JiraConnection::create([
                'connected_by_id' => $request->user()?->id,
                'available_sites' => $sites,
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'expires_at' => now()->addSeconds($tokens['expires_in']),
            ]);
        });

        if (count($sites) === 1) {
            return $this->useSite($connection, $sites[0]['id']);
        }

        Inertia::flash('toast', ['type' => 'info', 'message' => 'Escolha qual site do Jira o Notado deve usar.']);

        return to_route('admin.jira-connection.show');
    }

    public function selectSite(Request $request): RedirectResponse
    {
        $connection = JiraConnection::current();
        abort_if($connection === null, 404);

        $data = $request->validate([
            'site' => ['required', 'string', Rule::in(array_column($connection->available_sites ?? [], 'id'))],
        ]);

        return $this->useSite($connection, $data['site']);
    }

    public function disconnect(): RedirectResponse
    {
        JiraConnection::query()->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Jira desconectado. Para revogar também na Atlassian, remova o app em id.atlassian.com › Aplicativos conectados.',
        ]);

        return to_route('admin.jira-connection.show');
    }

    private function useSite(JiraConnection $connection, string $siteId): RedirectResponse
    {
        $site = collect($connection->available_sites)->firstWhere('id', $siteId);

        $connection->update([
            'cloud_id' => $site['id'] ?? null,
            'site_url' => $site['url'] ?? null,
            'site_name' => $site['name'] ?? null,
        ]);

        try {
            $account = app(JiraClient::class)->myself();
            $connection->update(['account_name' => (string) ($account['displayName'] ?? '')]);
        } catch (JiraException $exception) {
            return $this->fail($exception->getMessage());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Conectado ao Jira {$connection->site_name}."]);

        return to_route('admin.jira-connection.show');
    }

    private function fail(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return to_route('admin.jira-connection.show');
    }
}
