<?php

namespace App\Services;

use App\Models\GeneralSetting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class BrandingService
{
    /**
     * @return array<string, mixed>
     */
    public function forUser(?User $user): array
    {
        $settings = GeneralSetting::values();
        $unit = $user?->loadMissing('unit')->unit;

        return $this->forUnit($unit, $settings);
    }

    /**
     * @param  array<string, mixed>|null  $settings
     * @return array<string, mixed>
     */
    public function forUnit(?Unit $unit, ?array $settings = null): array
    {
        $settings ??= GeneralSetting::values();
        $logoPath = filled($unit?->logo_path) ? $unit->logo_path : ($settings['brand_logo_path'] ?? null);
        $faviconPath = filled($unit?->favicon_path) ? $unit->favicon_path : ($settings['favicon_path'] ?? null);

        return [
            ...$settings,
            'brand_logo_path' => $logoPath,
            'favicon_path' => $faviconPath,
            'brand_logo_url' => $logoPath ? Storage::disk('public')->url($logoPath) : null,
            'favicon_url' => $faviconPath ? Storage::disk('public')->url($faviconPath) : null,
            'unit_name' => $unit?->name,
        ];
    }
}
