<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

class UserController extends AbstractController
{
    #[Route('api/me')]
    public function me()
    {
        if ($this->getUser()) {
            return $this->json($this->getUser());
        }
    }
}
