<?php

namespace App\Jira;

use App\Models\JiraConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Atlassian OAuth 2.0 (3LO): authorize, exchange the code and keep the
 * access token fresh. Refresh tokens rotate on every use, so refreshing is
 * serialized with a lock: two concurrent refreshes would revoke the grant.
 */
class JiraOAuth
{
    public const SCOPES = ['read:jira-work', 'read:jira-user', 'offline_access'];

    private const AUTHORIZE_URL = 'https://auth.atlassian.com/authorize';

    private const TOKEN_URL = 'https://auth.atlassian.com/oauth/token';

    private const RESOURCES_URL = 'https://api.atlassian.com/oauth/token/accessible-resources';

    /** Refresh a little before expiry to absorb clock skew and slow requests. */
    private const EXPIRY_MARGIN_SECONDS = 60;

    public function isConfigured(): bool
    {
        return filled(config('services.jira.client_id')) && filled(config('services.jira.client_secret'));
    }

    public function authorizationUrl(string $state): string
    {
        return self::AUTHORIZE_URL.'?'.http_build_query([
            'audience' => 'api.atlassian.com',
            'client_id' => config('services.jira.client_id'),
            'scope' => implode(' ', self::SCOPES),
            'redirect_uri' => $this->redirectUri(),
            'state' => $state,
            'response_type' => 'code',
            'prompt' => 'consent',
        ]);
    }

    /**
     * @return array{access_token: string, refresh_token: string, expires_in: int}
     */
    public function exchangeCode(string $code): array
    {
        return $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
        ]);
    }

    /**
     * Jira sites the person who authorized can reach with this app.
     *
     * @return array<int, array{id: string, name: string, url: string}>
     */
    public function accessibleSites(string $accessToken): array
    {
        $response = Http::withToken($accessToken)->acceptJson()->timeout(20)->get(self::RESOURCES_URL);

        if (! $response->successful()) {
            throw new JiraException('Não foi possível listar os sites do Jira autorizados.');
        }

        return collect((array) $response->json())
            ->filter(fn (array $site) => in_array('read:jira-work', $site['scopes'] ?? [], true))
            ->map(fn (array $site) => [
                'id' => (string) $site['id'],
                'name' => (string) ($site['name'] ?? $site['url']),
                'url' => rtrim((string) $site['url'], '/'),
            ])
            ->values()
            ->all();
    }

    /**
     * A valid access token for the connection, refreshing it when needed.
     */
    public function accessToken(JiraConnection $connection): string
    {
        if (! $this->expiresSoon($connection)) {
            return $connection->access_token;
        }

        return Cache::lock('jira-oauth-refresh', 30)->block(15, function () use ($connection) {
            // Another process may have refreshed while we waited for the lock.
            $connection->refresh();

            if (! $this->expiresSoon($connection)) {
                return $connection->access_token;
            }

            return $this->refreshToken($connection);
        });
    }

    /**
     * Force a refresh, e.g. after Jira rejected a token that looked valid.
     */
    public function refreshToken(JiraConnection $connection): string
    {
        try {
            $tokens = $this->tokenRequest([
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->refresh_token,
            ]);
        } catch (JiraException $exception) {
            $connection->update(['error' => $exception->getMessage()]);

            throw $exception;
        }

        $connection->update([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'expires_at' => now()->addSeconds($tokens['expires_in']),
            'error' => null,
        ]);

        return $tokens['access_token'];
    }

    public function redirectUri(): string
    {
        return route('admin.jira-connection.callback');
    }

    private function expiresSoon(JiraConnection $connection): bool
    {
        return $connection->expires_at->subSeconds(self::EXPIRY_MARGIN_SECONDS)->isPast();
    }

    /**
     * @param  array<string, string>  $grant
     * @return array{access_token: string, refresh_token: string, expires_in: int}
     */
    private function tokenRequest(array $grant): array
    {
        if (! $this->isConfigured()) {
            throw new JiraException('O app do Jira não está configurado. Preencha JIRA_CLIENT_ID e JIRA_CLIENT_SECRET no .env.');
        }

        try {
            $response = Http::acceptJson()->timeout(20)->post(self::TOKEN_URL, [
                ...$grant,
                'client_id' => config('services.jira.client_id'),
                'client_secret' => config('services.jira.client_secret'),
            ]);
        } catch (ConnectionException) {
            throw new JiraException('Não foi possível falar com a Atlassian. Tente de novo em instantes.');
        }

        if ($response->status() === 403 || $this->isInvalidGrant($response)) {
            throw new JiraException('A autorização do Jira expirou ou foi revogada. Reconecte em Administração › Jira.');
        }

        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            throw new JiraException("A Atlassian recusou a autorização (erro {$response->status()}).");
        }

        return [
            'access_token' => (string) $response->json('access_token'),
            'refresh_token' => (string) $response->json('refresh_token'),
            'expires_in' => (int) $response->json('expires_in', 3600),
        ];
    }

    private function isInvalidGrant(Response $response): bool
    {
        return $response->json('error') === 'invalid_grant';
    }
}
