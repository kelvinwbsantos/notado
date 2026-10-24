<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property int|null $team_id
 * @property string $name
 * @property string|null $search_name
 * @property string $email
 * @property bool $is_admin
 * @property string|null $job_title
 * @property Carbon|null $hired_on
 * @property string|null $birthday "MM-DD", no year
 * @property string|null $avatar
 * @property string|null $jira_account_id
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'team_id', 'job_title', 'hired_on', 'birthday', 'avatar', 'jira_account_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'hired_on' => 'date',
            'is_admin' => 'boolean',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Keep an accent-free copy of the name so "julia" finds "Júlia".
     *
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => [
                'name' => $value,
                'search_name' => self::normalizeForSearch($value),
            ],
        );
    }

    public static function normalizeForSearch(string $value): string
    {
        return Str::lower(Str::ascii(trim($value)));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function nameLike(Builder $query, string $term): void
    {
        $query->where('search_name', 'like', '%'.self::normalizeForSearch($term).'%');
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return HasOne<Team, $this>
     */
    public function managedTeam(): HasOne
    {
        return $this->hasOne(Team::class, 'manager_id');
    }

    /**
     * @return HasMany<Recognition, $this>
     */
    public function receivedRecognitions(): HasMany
    {
        return $this->hasMany(Recognition::class, 'recipient_id');
    }

    /**
     * @return HasMany<Recognition, $this>
     */
    public function sentRecognitions(): HasMany
    {
        return $this->hasMany(Recognition::class, 'sender_id');
    }

    /**
     * @return HasMany<Contribution, $this>
     */
    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    /**
     * @return HasMany<RecognitionTrigger, $this>
     */
    public function recognitionTriggers(): HasMany
    {
        return $this->hasMany(RecognitionTrigger::class);
    }

    /**
     * Whether this user manages the team the other person belongs to.
     */
    public function manages(User $other): bool
    {
        return $other->team_id !== null
            && $other->id !== $this->id
            && $this->managedTeam?->id === $other->team_id;
    }

    /**
     * Whole days since this person last received a recognition, or null if never.
     */
    public function daysWithoutRecognition(): ?int
    {
        $last = $this->getAttribute('received_recognitions_max_created_at')
            ?? $this->receivedRecognitions()->max('created_at');

        return $last === null ? null : (int) Carbon::parse($last)->diffInDays(now());
    }
}
