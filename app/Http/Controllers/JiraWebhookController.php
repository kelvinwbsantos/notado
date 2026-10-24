<?php

namespace App\Http\Controllers;

use App\Jobs\SyncJiraIssue;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JiraWebhookController extends Controller
{
    /**
     * Webhooks created in the Jira UI aren't signed, so the URL carries a
     * secret. When Jira does sign the request (webhooks registered through
     * the API), the signature must match too.
     */
    public function __invoke(Request $request, string $secret): JsonResponse
    {
        $expected = config('services.jira.webhook_secret');

        abort_unless(is_string($expected) && $expected !== '' && hash_equals($expected, $secret), 404);

        $signature = $request->header('X-Hub-Signature');

        if (is_string($signature)) {
            $computed = 'sha256='.hash_hmac('sha256', $request->getContent(), $expected);
            abort_unless(hash_equals($computed, $signature), 401);
        }

        $key = $request->input('issue.key');
        $project = $request->input('issue.fields.project.key');

        if (is_string($key) && is_string($project)) {
            $team = Team::where('jira_project_key', $project)->first();

            if ($team !== null) {
                SyncJiraIssue::dispatch($team->id, $key);
            }
        }

        return response()->json(['ok' => true], 202);
    }
}
