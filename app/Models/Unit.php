<?php

namespace App\Models;

use App\Services\BrandingService;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'phone', 'email', 'address', 'number', 'neighborhood', 'city', 'state', 'zip_code', 'active', 'logo_path', 'favicon_path'])]
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    /**
     * Unit logos and favicons are part of the branding memoized for the request.
     */
    protected static function booted(): void
    {
        static::saved(static fn (): mixed => app()->forgetInstance(BrandingService::class));
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'manager_unit');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }
}
