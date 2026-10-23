<?php

namespace App\Models;

use Database\Factories\CultureValueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A company value a recognition can highlight, such as "Colaboração".
 *
 * @property int $id
 * @property string $name
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'position'])]
class CultureValue extends Model
{
    /** @use HasFactory<CultureValueFactory> */
    use HasFactory;

    /**
     * @return BelongsToMany<Recognition, $this>
     */
    public function recognitions(): BelongsToMany
    {
        return $this->belongsToMany(Recognition::class);
    }
}
