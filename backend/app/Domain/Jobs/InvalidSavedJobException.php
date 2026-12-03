<?php

declare(strict_types=1);

namespace App\Domain\Jobs;

use DomainException;

final class InvalidSavedJobException extends DomainException {}
