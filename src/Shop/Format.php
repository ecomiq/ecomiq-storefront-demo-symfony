<?php

namespace App\Shop;

final class Format
{
    private const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    public static function variant(string $title, ?string $label): ?string
    {
        return null === $label || '' === $label || $label === $title ? null : $label;
    }

    public static function quantity(int|float $quantity): string
    {
        return floor($quantity) == $quantity ? (string) (int) $quantity : (string) $quantity;
    }

    public static function address(array $address): string
    {
        return self::join(', ', [$address['address1'] ?? null, $address['district'] ?? null, $address['province'] ?? null]);
    }

    public static function contact(array $cart): string
    {
        return self::join(' · ', [$cart['email'] ?? null, $cart['phone'] ?? null]);
    }

    public static function orNull(?string $value): ?string
    {
        return null === $value || '' === $value ? null : $value;
    }

    public static function longDate(?string $value, string $timeZone): ?string
    {
        if (null === $value) {
            return null;
        }

        try {
            $date = (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone($timeZone));
        } catch (\Exception) {
            return null;
        }

        return \sprintf('%s de %s de %s, %s', $date->format('j'), self::MONTHS[(int) $date->format('n') - 1], $date->format('Y'), $date->format('H:i'));
    }

    private static function join(string $separator, array $parts): string
    {
        return implode($separator, array_filter($parts, fn (?string $part): bool => null !== $part && '' !== $part));
    }
}
