<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The OAuth 2.0 grant that links this installation to a Jira Cloud site.
 * Tokens are encrypted at rest with the application key.
 *
 * @property int $id
 * @property int|null $connected_by_id
 * @property string|null $account_name
 * @property string|null $cloud_id
 * @property string|null $site_url
 * @property string|null $site_name
 * @property array<int, array{id: string, name: string, url: string}>|null $available_sites
 * @property string $access_token
 * @property string $refresh_token
 * @property Carbon $expires_at
 * @property string|null $error Set when the grant stopped working and needs reconnecting.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['connected_by_id', 'account_name', 'cloud_id', 'site_url', 'site_name', 'available_sites', 'access_token', 'refresh_token', 'expires_at', 'error'])]
#[Hidden(['access_token', 'refresh_token'])]
class JiraConnection extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'available_sites' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * The installation's connection, if any. Notado talks to a single Jira site.
     */
    public static function current(): ?self
    {
        return self::latest('id')->first();
    }

    /**
     * Connected to a site and still working.
     */
    public function isReady(): bool
    {
        return $this->cloud_id !== null && $this->error === null;
    }

    public function apiBaseUrl(): string
    {
        return "https://api.atlassian.com/ex/jira/{$this->cloud_id}";
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by_id');
    }
}
