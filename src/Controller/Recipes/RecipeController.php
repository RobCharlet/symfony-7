<?php

namespace App\Controller\Recipes;

use App\Repository\RecipeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class RecipeController extends AbstractController
{
    public function __construct(
        private readonly RecipeRepository $recipeRepository,
    )
    {
    }

    #[Route('/recettes/{id}', name: 'recipe.show')]
    public function show(int $id): Response
    {
        $recipe = $this->recipeRepository->find($id);

        if (!$recipe) {
            throw $this->createNotFoundException('Recipe not found');
        }

        return $this->render('recipes/show.html.twig', [
            'recipe' => $recipe,
        ]);
    }
}
