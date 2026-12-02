<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

final readonly class YearMonth
{
    public function __construct(
        public int $year,
        public int $month,
    ) {
        if ($year < 1900 || $year > 9999 || $month < 1 || $month > 12) {
            throw new InvalidProfessionalProfileException(sprintf('Invalid year and month: %d-%d.', $year, $month));
        }
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $matches) !== 1) {
            throw new InvalidProfessionalProfileException(sprintf('"%s" is not a YYYY-MM month.', $value));
        }

        return new self((int) $matches[1], (int) $matches[2]);
    }

    public function isBefore(self $other): bool
    {
        return [$this->year, $this->month] < [$other->year, $other->month];
    }

    public function toString(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->month);
    }
}
