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
        $days = $this->user->daysWithoutRecognition();

        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'title' => $this->title,
            'summary' => $this->summary,
            'tag' => $this->rule->tag($days),
            'reason' => $this->rule->reason(),
            'days_without_recognition' => $days,
            'person' => PersonResource::make($this->user),
            'contributions' => ContributionResource::collection($this->contributions),
        ];
    }
}
