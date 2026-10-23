<?php

namespace App\Models;

use App\Enums\ContributionKind;
use Database\Factories\ContributionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A registered fact about someone's work on an issue: a delivery, review,
 * test or help. The external id keeps Jira webhook imports idempotent.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $jira_issue_id
 * @property int|null $confirmed_by_id
 * @property ContributionKind $kind
 * @property string $description
 * @property string|null $external_id
 * @property Carbon $occurred_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'jira_issue_id', 'confirmed_by_id', 'kind', 'description', 'external_id', 'occurred_at'])]
class Contribution extends Model
{
    /** @use HasFactory<ContributionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ContributionKind::class,
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<JiraIssue, $this>
     */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(JiraIssue::class, 'jira_issue_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_id');
    }

    /**
     * @return BelongsToMany<RecognitionTrigger, $this>
     */
    public function triggers(): BelongsToMany
    {
        return $this->belongsToMany(RecognitionTrigger::class);
    }
}
