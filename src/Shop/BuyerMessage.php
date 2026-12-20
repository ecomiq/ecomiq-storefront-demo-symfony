<?php

namespace App\Shop;

use App\Ecomiq\ApiError;

final class BuyerMessage
{
    private const GONE = 'Tu carrito ya no está disponible. Vuelve a agregar los productos.';

    private const PROMOTION = 'Un descuento dejó de aplicar y cambió el total. Revísalo y confirma otra vez.';

    private const MESSAGES = [
        'Catalog.InsufficientStock' => 'No hay stock para esa cantidad. Prueba con menos unidades.',
        'Catalog.VariantNotFound' => 'Esa variante ya no está a la venta.',
        'Carts.NotFound' => self::GONE,
        'Carts.NotActive' => self::GONE,
        'Checkout.InProgress' => 'Ya estamos procesando tu pedido. Espera un momento.',
        'ShippingMethods.RateNotFound' => 'Ese envío ya no está disponible. Elige otro.',
        'Payments.MethodNotAvailable' => 'Ese método de pago ya no está disponible. Elige otro.',
        'Payments.Rejected' => 'La pasarela rechazó el pago. Prueba con otro método.',
        'Promotions.CodeNoLongerApplies' => self::PROMOTION,
        'Promotions.NoLongerApplies' => self::PROMOTION,
    ];

    private const FIELDS = [
        'email' => 'correo',
        'phone' => 'teléfono',
        'firstName' => 'nombre',
        'name' => 'nombre',
        'lastName' => 'apellido',
        'address1' => 'dirección',
        'department' => 'ubicación',
        'departmentCode' => 'ubicación',
        'province' => 'ubicación',
        'provinceCode' => 'ubicación',
        'city' => 'ubicación',
        'district' => 'ubicación',
        'districtCode' => 'ubicación',
    ];

    public static function from(ApiError $error): string
    {
        if (429 === $error->status) {
            return 'Hiciste muchos intentos seguidos. Espera unos segundos y vuelve a probar.';
        }

        return match ($error->problemCode) {
            null => 'No pudimos completar este paso. Inténtalo de nuevo.',
            'Common.Validation' => self::validation($error),
            default => self::MESSAGES[$error->problemCode]
                ?? "No pudimos completar este paso ({$error->problemCode}). Inténtalo de nuevo.",
        };
    }

    private static function validation(ApiError $error): string
    {
        $labels = [];
        foreach ($error->fields() as $field) {
            $path = explode('.', $field);
            $label = self::FIELDS[end($path)] ?? null;
            if (null !== $label && !\in_array($label, $labels, true)) {
                $labels[] = $label;
            }
        }

        if ([] === $labels) {
            return 'Revisa los datos e inténtalo de nuevo.';
        }

        return 'Revisa estos datos: '.implode(', ', $labels).'.';
    }
}
