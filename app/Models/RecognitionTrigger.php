<?php

namespace App\Models;

use App\Enums\ContributionKind;
use App\Enums\TriggerRule;
use Database\Factories\RecognitionTriggerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A recognition opportunity raised by a rule over registered contributions.
 *
 * @property int $id
 * @property int $user_id
 * @property ContributionKind|null $kind
 * @property TriggerRule $rule
 * @property string $title
 * @property string $summary
 * @property Carbon|null $due_on
 * @property Carbon|null $deferred_at
 * @property Carbon|null $resolved_at
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'kind', 'rule', 'title', 'summary', 'due_on', 'deferred_at', 'resolved_at'])]
class RecognitionTrigger extends Model
{
    /** @use HasFactory<RecognitionTriggerFactory> */
    use HasFactory;

    /** Occasions show up this many days before their date… */
    public const LEAD_DAYS = 7;

    /** …and stay this many days after it. */
    public const GRACE_DAYS = 2;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ContributionKind::class,
            'rule' => TriggerRule::class,
            'due_on' => 'date',
            'deferred_at' => 'datetime',
            'resolved_at' => 'datetime',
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
     * The facts that support this opportunity.
     *
     * @return BelongsToMany<Contribution, $this>
     */
    public function contributions(): BelongsToMany
    {
        return $this->belongsToMany(Contribution::class);
    }

    /**
     * @return HasOne<Recognition, $this>
     */
    public function recognition(): HasOne
    {
        return $this->hasOne(Recognition::class, 'trigger_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * Pending triggers that are still timely: occasions expire after their grace period.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->pending()->where(fn (Builder $query) => $query
            ->whereNull('due_on')
            ->orWhereDate('due_on', '>=', today()->subDays(self::GRACE_DAYS)));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function contributionBased(Builder $query): void
    {
        $query->whereNotIn('rule', array_filter(TriggerRule::cases(), fn (TriggerRule $rule) => $rule->isDateSensitive()));
    }

    public function isDateSensitive(): bool
    {
        return $this->rule->isDateSensitive();
    }

    /**
     * Days until the occasion (negative once it passed); 0 for contribution triggers.
     */
    public function daysUntil(): int
    {
        return $this->due_on === null ? 0 : (int) today()->diffInDays($this->due_on, false);
    }

    public function tag(): string
    {
        $years = $this->rule === TriggerRule::WorkAnniversary && $this->due_on && $this->user->hired_on
            ? $this->due_on->year - $this->user->hired_on->year
            : null;

        return $this->rule->tag(
            $this->isDateSensitive() ? null : $this->user->daysWithoutRecognition(),
            $this->daysUntil(),
            $years,
        );
    }
}
