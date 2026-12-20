<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class GeoController extends ShopController
{
    #[Route('/geo/provinces', name: 'geo_provinces', methods: ['GET'])]
    public function provinces(Request $request): JsonResponse
    {
        $country = $this->shop->store()['countryCode'];

        return $this->areas($this->api->provinces($country, $request->query->getString('departmentCode')));
    }

    #[Route('/geo/districts', name: 'geo_districts', methods: ['GET'])]
    public function districts(Request $request): JsonResponse
    {
        $country = $this->shop->store()['countryCode'];

        return $this->areas($this->api->districts($country, $request->query->getString('provinceCode')));
    }

    private function areas(array $areas): JsonResponse
    {
        return $this->json(array_map(fn (array $area): array => [
            'code' => $area['code'],
            'name' => $area['name'],
        ], $areas));
    }
}
