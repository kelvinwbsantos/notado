<?php

namespace App\Models;

use App\Enums\Visibility;
use Database\Factories\RecognitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
}
