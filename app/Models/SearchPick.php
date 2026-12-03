<?php

namespace App\Models;

use App\Enums\CrateEntityType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One time somebody chose a search result while setting up a ranking, tier list or
 * review. Anonymous on purpose: it counts interest, not people.
 */
class SearchPick extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'searched_entity_id',
        'domain',
    ];

    protected function casts(): array
    {
        return [
            'domain' => CrateEntityType::class,
        ];
    }

    /* Relationships */

    public function entity(): BelongsTo
    {
        return $this->belongsTo(SearchedEntity::class, 'searched_entity_id');
    }
}
