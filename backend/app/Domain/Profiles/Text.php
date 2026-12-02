<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

use Illuminate\Support\Str;

final class Text
{
    public static function required(string $value, string $field): string
    {
        $value = Str::trim($value);

        if (blank($value)) {
            throw new InvalidProfessionalProfileException("{$field} must not be empty.");
        }

        return $value;
    }

    public static function optional(?string $value): ?string
    {
        $value = Str::trim($value ?? '');

        return filled($value) ? $value : null;
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    public static function requiredList(array $values, string $field): array
    {
        return array_map(static fn (string $value): string => self::required($value, $field), $values);
    }
}
