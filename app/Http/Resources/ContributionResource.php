<?php

namespace App\Http\Resources;

use App\Models\Contribution;
use App\Models\JiraConnection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Contribution
 */
class ContributionResource extends JsonResource
{
    /**
     * Resolved once per request: every card would otherwise query it.
     */
    private static function siteUrl(): ?string
    {
        return once(fn () => JiraConnection::current()?->site_url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $jiraUrl = self::siteUrl();

        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'kind_label' => $this->kind->label(),
            'description' => $this->description,
            'occurred_at' => $this->occurred_at->toIso8601String(),
            'confirmed_by' => $this->confirmedBy?->name,
            'issue' => $this->issue ? [
                'key' => $this->issue->key,
                'summary' => $this->issue->summary,
                'url' => is_string($jiraUrl) && $jiraUrl !== '' ? rtrim($jiraUrl, '/').'/browse/'.$this->issue->key : null,
            ] : null,
        ];
    }
}
