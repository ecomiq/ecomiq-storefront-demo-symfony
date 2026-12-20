<?php

namespace App\Controller;

use App\Ecomiq\ApiError;
use App\Ecomiq\Storefront;
use App\Shop\BuyerMessage;
use App\Shop\Shop;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

abstract class ShopController extends AbstractController
{
    public function __construct(
        protected readonly Storefront $api,
        protected readonly Shop $shop,
    ) {
    }

    protected function page(string $template, string $title, array $data = [], int $status = 200): Response
    {
        return $this->render($template, ['layout' => $this->shop->layout($title), ...$data], new Response(status: $status));
    }

    protected function message(string $title, string $heading, string $message, int $status): Response
    {
        return $this->page('message.html.twig', $title, ['heading' => $heading, 'message' => $message], $status);
    }

    protected function rejected(ApiError $error, string $route): RedirectResponse
    {
        if (!$error->isRejection()) {
            throw $error;
        }

        $this->addFlash('notice', BuyerMessage::from($error));

        return $this->redirectToRoute($route);
    }

    protected function checkForm(Request $request): void
    {
        if (!$this->isCsrfTokenValid('submit', $request->getPayload()->getString('_token'))) {
            throw new AccessDeniedHttpException('El formulario no viene de esta tienda.');
        }
    }
}
