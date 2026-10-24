<?php

namespace App\Jira;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for the Jira Cloud REST API v3, authenticated with an
 * Atlassian account e-mail and API token.
 */
class JiraClient
{
    /** Safety net against the /search/jql pagination loops reported by Atlassian users. */
    private const MAX_SEARCH_PAGES = 50;

    public function __construct(
        private readonly ?string $url,
        private readonly ?string $email,
        private readonly ?string $token,
    ) {}

    public static function fromConfig(): self
    {
        $config = config('services.jira');

        return new self(
            is_string($config['url'] ?? null) ? rtrim($config['url'], '/') : null,
            is_string($config['email'] ?? null) ? $config['email'] : null,
            is_string($config['token'] ?? null) ? $config['token'] : null,
        );
    }

    public function isConfigured(): bool
    {
        return filled($this->url) && filled($this->email) && filled($this->token);
    }

    public function siteUrl(): ?string
    {
        return $this->url;
    }

    /**
     * The account behind the API token; doubles as a connection check.
     *
     * @return array<string, mixed>
     */
    public function myself(): array
    {
        return $this->get('/rest/api/3/myself');
    }

    /**
     * Distinct workflow statuses used by the project's issue types.
     *
     * @return list<array{name: string, category: string}>
     */
    public function projectStatuses(string $projectKey): array
    {
        $statuses = [];

        foreach ($this->get("/rest/api/3/project/{$projectKey}/statuses") as $issueType) {
            foreach ($issueType['statuses'] ?? [] as $status) {
                $statuses[$status['name']] ??= [
                    'name' => (string) $status['name'],
                    'category' => (string) ($status['statusCategory']['key'] ?? ''),
                ];
            }
        }

        return array_values($statuses);
    }

    /**
     * People who can be assigned issues in the project.
     *
     * @return list<array{accountId: string, displayName: string, emailAddress: string|null}>
     */
    public function assignableUsers(string $projectKey): array
    {
        $users = [];
        $startAt = 0;

        do {
            $page = $this->get('/rest/api/3/user/assignable/search', [
                'project' => $projectKey,
                'startAt' => $startAt,
                'maxResults' => 100,
            ]);

            foreach ($page as $user) {
                if (($user['accountType'] ?? 'atlassian') !== 'atlassian') {
                    continue; // Skip apps and bots.
                }

                $users[] = [
                    'accountId' => (string) $user['accountId'],
                    'displayName' => (string) ($user['displayName'] ?? $user['accountId']),
                    'emailAddress' => isset($user['emailAddress']) ? (string) $user['emailAddress'] : null,
                ];
            }

            $startAt += 100;
        } while (count($page) === 100);

        return $users;
    }

    /**
     * Issues matching a JQL query, following nextPageToken defensively.
     *
     * @param  list<string>  $fields
     * @return list<array<string, mixed>>
     */
    public function searchIssues(string $jql, array $fields, int $pageSize = 100): array
    {
        $issues = [];
        $token = null;
        $seenTokens = [];

        for ($page = 0; $page < self::MAX_SEARCH_PAGES; $page++) {
            $response = $this->post('/rest/api/3/search/jql', array_filter([
                'jql' => $jql,
                'fields' => $fields,
                'maxResults' => $pageSize,
                'nextPageToken' => $token,
            ]));

            $batch = $response['issues'] ?? [];
            array_push($issues, ...$batch);
            $token = $response['nextPageToken'] ?? null;

            if ($token === null || count($batch) < $pageSize || isset($seenTokens[$token])) {
                break;
            }

            $seenTokens[$token] = true;
        }

        return $issues;
    }

    /**
     * Every changelog entry of an issue, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function changelog(string $issueKey): array
    {
        $entries = [];
        $startAt = 0;

        do {
            $page = $this->get("/rest/api/3/issue/{$issueKey}/changelog", ['startAt' => $startAt, 'maxResults' => 100]);
            $values = $page['values'] ?? [];
            array_push($entries, ...$values);
            $startAt += count($values);
        } while ($values !== [] && ! ($page['isLast'] ?? true));

        return $entries;
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public function issue(string $issueKey, array $fields): array
    {
        return $this->get("/rest/api/3/issue/{$issueKey}", ['fields' => implode(',', $fields)]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     */
    private function get(string $path, array $query = []): array
    {
        return $this->send(fn (PendingRequest $http) => $http->get($path, $query));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<mixed>
     */
    private function post(string $path, array $body): array
    {
        return $this->send(fn (PendingRequest $http) => $http->post($path, $body));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<mixed>
     */
    private function send(callable $call): array
    {
        if (! $this->isConfigured()) {
            throw new JiraException('O Jira ainda não está configurado. Preencha JIRA_URL, JIRA_EMAIL e JIRA_API_TOKEN.');
        }

        $http = Http::baseUrl((string) $this->url)
            ->withBasicAuth((string) $this->email, (string) $this->token)
            ->acceptJson()
            ->timeout(20)
            ->retry(3, fn (int $attempt) => $attempt * 1000, fn ($exception) => $exception instanceof RequestException
                && in_array($exception->response->status(), [429, 502, 503, 504], true), throw: false);

        try {
            $response = $call($http);
        } catch (ConnectionException) {
            throw new JiraException("Não foi possível conectar a {$this->url}. Confira JIRA_URL.");
        }

        return match (true) {
            $response->successful() => (array) $response->json(),
            $response->status() === 401 => throw new JiraException('O Jira recusou as credenciais. Confira JIRA_EMAIL e JIRA_API_TOKEN.'),
            $response->status() === 403 => throw new JiraException('A conta do token não tem permissão para esse recurso no Jira.'),
            $response->status() === 404 => throw new JiraException('Recurso não encontrado no Jira. Confira a chave do projeto e se a conta do token tem acesso a ele.'),
            default => throw new JiraException("O Jira respondeu com erro {$response->status()}."),
        };
    }
}
