<?php

declare(strict_types=1);

namespace App\Application\Auth\Exceptions;

use RuntimeException;

/**
 * Deliberately carries no detail about which part of the credentials failed.
 */
final class InvalidCredentialsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The provided credentials are invalid.');
    }
}
