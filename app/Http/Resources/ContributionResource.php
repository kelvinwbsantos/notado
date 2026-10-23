<?php

namespace App\Http\Resources;

use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Contribution
 */
class ContributionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $jiraUrl = config('services.jira.url');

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
