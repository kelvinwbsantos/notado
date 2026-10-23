<?php

namespace App\Http\Resources;

use App\Models\RecognitionTrigger;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RecognitionTrigger
 */
class TriggerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind?->value,
            'rule' => $this->rule->value,
            'title' => $this->title,
            'summary' => $this->summary,
            'tag' => $this->resource->tag(),
            'reason' => $this->rule->reason(),
            'date_sensitive' => $this->isDateSensitive(),
            'due_on' => $this->due_on?->toDateString(),
            'days_until' => $this->due_on ? $this->daysUntil() : null,
            'days_without_recognition' => $this->user->daysWithoutRecognition(),
            'person' => PersonResource::make($this->user),
            'contributions' => ContributionResource::collection($this->contributions),
        ];
    }
}
