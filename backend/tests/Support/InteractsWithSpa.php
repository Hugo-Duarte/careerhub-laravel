<?php

declare(strict_types=1);

namespace Tests\Support;

use Tests\TestCase;

/**
 * Makes test requests look like they come from the first-party SPA, so
 * Sanctum treats them as stateful (session started, CSRF middleware applied;
 * note Laravel skips CSRF token verification while running unit tests).
 *
 * @mixin TestCase
 */
trait InteractsWithSpa
{
    protected const string SPA_ORIGIN = 'http://127.0.0.1:5173';

    protected function fromSpa(): static
    {
        config(['sanctum.stateful' => ['127.0.0.1:5173']]);

        return $this->withHeader('Origin', self::SPA_ORIGIN);
    }
}
