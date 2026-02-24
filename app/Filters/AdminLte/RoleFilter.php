<?php

namespace App\Filters\AdminLte;

use JeroenNoten\LaravelAdminLte\Menu\Filters\FilterInterface;
use Illuminate\Support\Facades\Auth;

class RoleFilter implements FilterInterface
{
    public function transform($item)
    {
        if (!isset($item['role'])) {
            return $item;
        }

        $roles = is_array($item['role']) ? $item['role'] : [$item['role']];

        if (Auth::check() && Auth::user()->hasAnyRole($roles)) {
            return $item;
        }

        return false;
    }
}
