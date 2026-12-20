<?php

namespace App\EventListener;

use App\Ecomiq\ApiError;
use App\Shop\Shop;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -64)]
final class ErrorPages
{
    public function __construct(
        private readonly Shop $shop,
        private readonly Environment $twig,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $error = $event->getThrowable();
        if ($error instanceof NotFoundHttpException) {
            $event->setResponse($this->notFound());
        } elseif ($error instanceof ApiError) {
            $event->setResponse($this->unavailable());
        }
    }

    private function notFound(): Response
    {
        try {
            $layout = $this->shop->layout('Página no encontrada');
        } catch (ApiError) {
            return $this->unavailable();
        }

        return $this->page($layout, 'No encontramos esta página', 'Puede que el producto ya no esté publicado.', Response::HTTP_NOT_FOUND);
    }

    private function unavailable(): Response
    {
        return $this->page(Shop::fallbackLayout(), 'Algo salió mal', 'No pudimos cargar la tienda. Inténtalo de nuevo en unos segundos.', Response::HTTP_BAD_GATEWAY);
    }

    private function page(array $layout, string $heading, string $message, int $status): Response
    {
        return new Response($this->twig->render('message.html.twig', [
            'layout' => $layout,
            'heading' => $heading,
            'message' => $message,
        ]), $status);
    }
}
