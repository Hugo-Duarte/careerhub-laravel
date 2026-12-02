<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

use BackedEnum;

final class Text
{
    public static function required(string $value, string $field): string
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidProfessionalProfileException("{$field} must not be empty.");
        }

        return $value;
    }

    public static function optional(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    public static function requiredList(array $values, string $field): array
    {
        return array_map(static fn (string $value): string => self::required($value, $field), $values);
    }

    /**
     * @template T of BackedEnum
     *
     * @param  list<T>  $values
     * @return list<T>
     */
    public static function distinctEnums(array $values, string $field): array
    {
        $keys = array_map(static fn (BackedEnum $value): string|int => $value->value, $values);

        if (count($keys) !== count(array_unique($keys))) {
            throw new InvalidProfessionalProfileException("{$field} must not contain duplicates.");
        }

        return $values;
    }
}
