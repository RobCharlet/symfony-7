<?php

namespace App\Controller\API;

use App\Entity\Post;
use App\Repository\PostRepository;
use App\ValueResolver\Attribute\MapHydratedEntity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\AsciiSlugger;

final class PostController extends AbstractController
{
    #[Route('/api/posts', name: 'post', methods: ['GET'])]
    public function index(
        PostRepository $postRepository,
    ): Response
    {
        return $this->json(
            $postRepository->findAll(),
        );
    }

    #[Route('/api/posts', name: 'app_post_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload(serializationContext: ['groups' => ['write']])]
        Post $post,
        EntityManagerInterface $em,
    ): Response
    {
        $slugger = new AsciiSlugger();
        $post->setSlug($slugger->slug(strtolower($post->getTitle())));
        $post->setCreatedAt(new \DateTimeImmutable());
        $em->persist($post);
        $em->flush();

        return $this->json($post, Response::HTTP_CREATED);
    }

    #[Route('/api/posts/{post}', name: 'app_post_update', methods: ['PUT'])]
    public function update(
        #[MapHydratedEntity(groups: ['write'])]
        Post $post,
        EntityManagerInterface $em
    ): Response
    {
        // Traité maintenant par MapHydratedEntity
        /*$post = $serializer->deserialize(
            $request->getContent(),
            Post::class,
            $request->getContentTypeFormat(),
            ['groups' => ['write'], AbstractNormalizer::OBJECT_TO_POPULATE => $post]
        );

        $violations = $validator->validate($post);
        if ($violations->count() > 0) {
            return $this->json($violations, Response::HTTP_UNPROCESSABLE_ENTITY);
        }*/

        $em->flush();
        return $this->json($post);
    }
}
