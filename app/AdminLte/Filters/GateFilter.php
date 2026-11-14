<?php

namespace App\AdminLte\Filters;

use ColorlibHQ\AdminLte\Menu\Filters\FilterInterface;
use Illuminate\Support\Facades\Gate;

class GateFilter implements FilterInterface
{
    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    public function transform(array $item): ?array
    {
        if (isset($item['can']) && ! $this->allows($item)) {
            return null;
        }

        if (isset($item['submenu']) && is_array($item['submenu'])) {
            $item['submenu'] = array_values(array_filter(
                array_map(fn (array $child): ?array => $this->transform($child), $item['submenu']),
            ));
        }

        return $item;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function allows(array $item): bool
    {
        $params = $item['can_params'] ?? [];

        foreach ((array) $item['can'] as $ability) {
            if (Gate::allows($ability, $params)) {
                return true;
            }
        }

        return false;
    }
}
