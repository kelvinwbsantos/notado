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
 * @property ContributionKind $kind
 * @property TriggerRule $rule
 * @property string $title
 * @property string $summary
 * @property Carbon|null $deferred_at
 * @property Carbon|null $resolved_at
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'kind', 'rule', 'title', 'summary', 'deferred_at', 'resolved_at'])]
class RecognitionTrigger extends Model
{
    /** @use HasFactory<RecognitionTriggerFactory> */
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
            'rule' => TriggerRule::class,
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
}
