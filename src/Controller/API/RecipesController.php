<?php

namespace App\Controller\API;

use App\DTO\CreateRecipeDTO;
use App\DTO\PaginationDTO;
use App\DTO\UpdateRecipeDTO;
use App\Entity\Recipe;
use App\Repository\CategoryRepository;
use App\Repository\RecipeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Requirement\Requirement;

class RecipesController extends AbstractController
{
    #[Route("/api/recipes", methods: ["GET"])]
    public function index(
        RecipeRepository $repository,
        #[MapQueryString]
        PaginationDTO $paginationDTO,
    ): JsonResponse
    {
        $recipes = $repository->paginateRecipes($paginationDTO->page);

        return $this->json($recipes, 200, [], [
            'groups' => ['recipes.index'],
        ]);
    }

    #[Route("/api/recipes", methods: ["POST"])]
    public function create(
        #[MapRequestPayload] CreateRecipeDTO $dto,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $em
    ): JsonResponse
    {
        $recipe = new Recipe();
        $recipe->setTitle($dto->title);
        $recipe->setSlug($dto->slug);
        $recipe->setContent($dto->content);
        $recipe->setDuration($dto->duration);
        $recipe->setCreatedAt(new \DateTimeImmutable());
        $recipe->setUpdatedAt(new \DateTimeImmutable());

        if ($dto->categoryId !== null) {
            $category = $categoryRepository->find($dto->categoryId);
            if ($category) {
                $recipe->setCategory($category);
            }
        }

        $em->persist($recipe);
        $em->flush();

        return $this->json($recipe, 201, [], [
            'groups' => ['recipes.index', 'recipes.show'],
        ]);
    }

    #[Route("/api/recipes/{id}", methods: ["PUT", "PATCH"])]
    public function update(
        Recipe $recipe,
        #[MapRequestPayload] UpdateRecipeDTO $dto,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $em
    ): JsonResponse
    {
        if ($dto->title !== null) {
            $recipe->setTitle($dto->title);
        }

        if ($dto->slug !== null) {
            $recipe->setSlug($dto->slug);
        }

        if ($dto->content !== null) {
            $recipe->setContent($dto->content);
        }

        if ($dto->duration !== null) {
            $recipe->setDuration($dto->duration);
        }

        if ($dto->categoryId !== null) {
            $category = $categoryRepository->find($dto->categoryId);
            if ($category) {
                $recipe->setCategory($category);
            }
        }

        $recipe->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        return $this->json($recipe, 200, [], [
            'groups' => ['recipes.index', 'recipes.show'],
        ]);
    }

    #[Route("/api/recipes/{id}", requirements: ['id' => Requirement::DIGITS])]
    public function show(Recipe $recipe): JsonResponse
    {
        return $this->json($recipe, 200, [], [
            'groups' => ['recipes.index','recipes.show'],
        ]);
    }
}
