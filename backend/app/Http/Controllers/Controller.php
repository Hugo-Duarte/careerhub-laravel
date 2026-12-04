<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * The id of the user on the stateful session guard that `auth:sanctum` authenticates
     * SPA requests against (config/sanctum.php), read from the guard rather than Sanctum's
     * per-instance cache. Fails closed: without a positive integer id the request is unauthenticated.
     *
     * @throws AuthenticationException
     */
    protected function userId(Request $request): int
    {
        $user = $request->user('web');
        $id = $user instanceof Authenticatable ? $user->getAuthIdentifier() : null;

        if (! is_int($id) || $id < 1) {
            throw new AuthenticationException;
        }

        return $id;
    }
}
