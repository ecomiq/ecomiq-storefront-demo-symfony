<?php

namespace App\Shop;

final class Money
{
    private const WHOLE_CURRENCIES = ['CLP', 'COP', 'PYG', 'JPY', 'KRW', 'VND', 'ISK', 'UGX', 'XAF', 'XOF'];

    private const COMMA_DECIMAL_COUNTRIES = ['AR', 'BO', 'BR', 'CL', 'CO', 'EC', 'ES', 'PY', 'UY'];

    private const SYMBOLS = [
        'PEN' => 'S/',
        'BRL' => 'R$',
        'EUR' => '€',
        'USD' => '$',
        'COP' => '$',
        'CLP' => '$',
        'MXN' => '$',
        'ARS' => '$',
        'UYU' => '$',
    ];

    private readonly string $currency;

    private readonly string $country;

    public function __construct(string $currency, string $country)
    {
        $this->currency = strtoupper($currency);
        $this->country = strtoupper($country);
    }

    public function format(float $amount): string
    {
        $digits = \in_array($this->currency, self::WHOLE_CURRENCIES, true) ? 0 : 2;
        [$group, $decimal] = \in_array($this->country, self::COMMA_DECIMAL_COUNTRIES, true) ? ['.', ','] : [',', '.'];
        $sign = $amount < 0 && round(abs($amount), $digits) > 0 ? '-' : '';
        $symbol = self::SYMBOLS[$this->currency] ?? $this->currency;

        return $sign.$symbol."\u{a0}".number_format(abs($amount), $digits, $decimal, $group);
    }

    public function orFree(float $amount): string
    {
        return 0.0 === $amount ? 'Gratis' : $this->format($amount);
    }

    public function rate(float $price, ?float $discountedPrice): array
    {
        if (null === $discountedPrice || $discountedPrice >= $price) {
            return ['price' => $this->orFree($price), 'original' => null];
        }

        return ['price' => $this->orFree($discountedPrice), 'original' => $this->format($price)];
    }

    public function discount(float $amount): ?string
    {
        return 0.0 === $amount ? null : $this->format(-abs($amount));
    }

    public function tax(float $amount): ?string
    {
        return $amount > 0 ? $this->format($amount) : null;
    }
}
