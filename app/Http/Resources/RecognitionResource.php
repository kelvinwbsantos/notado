<?php

namespace App\Http\Resources;

use App\Models\Recognition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Recognition
 */
class RecognitionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'values' => $this->values->pluck('name'),
            'visibility' => $this->visibility->value,
            'visibility_label' => $this->visibility->label(),
            'created_at' => $this->created_at->toIso8601String(),
            'sender' => PersonResource::make($this->sender),
            'recipient' => PersonResource::make($this->recipient),
            'celebrations_count' => (int) $this->getAttribute('celebrants_count'),
            'celebrated' => (bool) $this->getAttribute('celebrated'),
            'can_celebrate' => $request->user()?->can('celebrate', $this->resource) ?? false,
        ];
    }
}
