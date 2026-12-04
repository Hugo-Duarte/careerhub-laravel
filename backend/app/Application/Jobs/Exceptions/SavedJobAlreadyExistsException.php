<?php

declare(strict_types=1);

namespace App\Application\Jobs\Exceptions;

use RuntimeException;

final class SavedJobAlreadyExistsException extends RuntimeException {}
