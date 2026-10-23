<?php

namespace App\Models;

use App\Enums\Visibility;
use Database\Factories\RecognitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $sender_id
 * @property int $recipient_id
 * @property int|null $team_id
 * @property int|null $trigger_id
 * @property string|null $title
 * @property string $message
 * @property Visibility $visibility
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['sender_id', 'recipient_id', 'team_id', 'trigger_id', 'title', 'message', 'visibility'])]
class Recognition extends Model
{
    /** @use HasFactory<RecognitionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => Visibility::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    /**
     * The team whose members can see a team-visible recognition.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return BelongsTo<RecognitionTrigger, $this>
     */
    public function trigger(): BelongsTo
    {
        return $this->belongsTo(RecognitionTrigger::class);
    }

    /**
     * @return BelongsToMany<CultureValue, $this>
     */
    public function values(): BelongsToMany
    {
        return $this->belongsToMany(CultureValue::class)->orderBy('position');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function celebrants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'recognition_celebrations')->withTimestamps();
    }

    /**
     * Recognitions the given user is allowed to read.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereIn('visibility', [Visibility::Company, Visibility::Profile])
            ->orWhere(fn (Builder $query) => $query
                ->where('visibility', Visibility::Team)
                ->where('team_id', $user->team_id))
            ->orWhere('sender_id', $user->id)
            ->orWhere('recipient_id', $user->id));
    }

    /**
     * Posts shared with the user's team, plus company-wide posts about its members.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inTeamFeed(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where('visibility', Visibility::Team)
                ->where('team_id', $user->team_id))
            ->orWhere(fn (Builder $query) => $query
                ->where('visibility', Visibility::Company)
                ->whereRelation('recipient', 'team_id', $user->team_id)));
    }

    /**
     * Company-wide posts, plus posts shared with the user's team.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inCompanyFeed(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('visibility', Visibility::Company)
            ->orWhere(fn (Builder $query) => $query
                ->where('visibility', Visibility::Team)
                ->where('team_id', $user->team_id)));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';
        $nameLike = '%'.User::normalizeForSearch($term).'%';

        $query->where(fn (Builder $query) => $query
            ->where('message', 'like', $like)
            ->orWhere('title', 'like', $like)
            ->orWhereRelation('sender', 'search_name', 'like', $nameLike)
            ->orWhereRelation('recipient', 'search_name', 'like', $nameLike));
    }

    /**
     * Load everything a recognition card needs for the given viewer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forCards(Builder $query, User $viewer): void
    {
        $query->with(['sender', 'recipient', 'values'])
            ->withCount('celebrants')
            ->withExists(['celebrants as celebrated' => fn (Builder $query) => $query->whereKey($viewer->id)])
            ->latest()
            ->latest('id');
    }
}
