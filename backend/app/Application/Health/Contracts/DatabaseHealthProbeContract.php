<?php

declare(strict_types=1);

namespace App\Application\Health\Contracts;

interface DatabaseHealthProbeContract
{
    /**
     * Returns true when the primary database accepts queries. Must not throw.
     */
    public function isAvailable(): bool;
}
