# Tienda de ejemplo en Symfony

Tienda de ejemplo sobre la [Storefront API de Ecomiq](https://docs.ecomiq.pe/es/docs/storefront), hecha con Symfony 8 y Twig. Las páginas se arman en el servidor; el JavaScript solo agrega los botones de cantidad y carga provincias y distritos al elegir la dirección.

Incluye catálogo con búsqueda, ficha de producto, carrito, checkout en tres pasos (datos, envío y pago) y la página del pedido con su estado y cómo pagarlo. El diseño es el del tema Básico de Ecomiq.

No usa base de datos ni Node: la caché va en archivos y la sesión solo guarda los avisos que se muestran después de una redirección.

## Requisitos

- PHP 8.4 o superior y Composer.
- Una tienda en Ecomiq.

## Cómo correrla

```bash
composer install
```

Crea `.env.local`, escribe en `ECOMIQ_STORE` el slug de tu tienda y arranca:

```bash
php -S 127.0.0.1:8000 -t public
```

La tienda queda en http://127.0.0.1:8000. Si tienes la CLI de Symfony, `symfony serve` también sirve.

## Configuración

| Variable | Qué es | Por defecto |
| --- | --- | --- |
| `ECOMIQ_STORE` | Slug o dominio de la tienda. Va en el header `x-Store-Domain` de cada llamada. | Obligatoria |
| `ECOMIQ_API_URL` | URL de la Storefront API. | `https://storefront.ecomiq.pe` |

## Dónde está cada cosa

- `src/Ecomiq/Storefront.php`: cliente de la Storefront API con el HttpClient de Symfony.
- `src/Controller/`: catálogo, carrito, checkout, pedidos y ubicaciones. Las rutas van en cada acción con `#[Route]`.
- `src/Shop/`: datos de la tienda y del carrito, formato de precios y mensajes para el comprador.
- `src/EventListener/ErrorPages.php`: las páginas de «no encontrado» y de tienda caída.
- `templates/`: plantillas Twig.

El carrito vive en la API. La tienda solo guarda su token en la cookie `ecomiq_cart`. Los datos de la tienda se guardan en caché cinco minutos.

Los formularios usan la protección CSRF sin sesión de Symfony: aceptan solo envíos que vienen de la misma tienda.

## Lo que no hace

- Pagos con tarjeta dentro de la página (`checkoutMode: embedded`): la demo no los muestra.
- Cuentas de cliente, cupones y horarios de entrega.
- Las pasarelas que redirigen devuelven al comprador al dominio principal de la tienda (`/orders/{token}/payment-return`). Para que vuelva a esta demo, publícala en ese dominio.

## Pruebas

```bash
php bin/phpunit
```

Las pruebas simulan la API con `MockHttpClient` (`tests/FakeApi.php`): no llaman a ninguna tienda.

## Créditos

- Fuente [Instrument Sans](https://github.com/Instrument/instrument-sans), con licencia SIL Open Font License 1.1 (`licenses/instrument-sans.txt`).
- Íconos de [Iconoir](https://iconoir.com), con licencia MIT (`licenses/iconoir.txt`).

## Licencia

Código con licencia [MIT](LICENSE).
