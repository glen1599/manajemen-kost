<?php

namespace App\Models;

use App\Enums\FacilityScope;
use Database\Factories\FacilityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'icon', 'scope', 'sort_order'])]
class Facility extends Model
{
    /** @use HasFactory<FacilityFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => FacilityScope::class,
        ];
    }

    /**
     * @return BelongsToMany<Room, $this>
     */
    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class);
    }

    #[Scope]
    protected function forRooms(Builder $query): void
    {
        $query->where('scope', FacilityScope::Kamar)->orderBy('sort_order');
    }

    #[Scope]
    protected function shared(Builder $query): void
    {
        $query->where('scope', FacilityScope::Umum)->orderBy('sort_order');
    }
}
