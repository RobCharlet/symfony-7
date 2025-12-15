<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class UserController extends AbstractController
{
    #[Route('api/me')]
    public function me(): JsonResponse
    {
        if ($this->getUser()) {
            return $this->json($this->getUser());
        }

        return new JsonResponse([
            'error' => 'Unauthorized'
        ]);
    }
}
