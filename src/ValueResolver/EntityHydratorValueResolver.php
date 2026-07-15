<?php

namespace App\ValueResolver;

use App\ValueResolver\Attribute\MapHydratedEntity;
use Symfony\Bridge\Doctrine\ArgumentResolver\EntityValueResolver;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;


// Reprend le fonctionnement de l'EntityValueResolver
final readonly class EntityHydratorValueResolver implements ValueResolverInterface
{
    private readonly EntityValueResolver $entityValueResolver;

    public function __construct(
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
        // Only used to create $entityValueResolver
        ManagerRegistry $managerRegistry,
        ?ExpressionLanguage $expressionLanguage = null,
    )
    {
        $this->entityValueResolver = new EntityValueResolver(
            $managerRegistry,
            $expressionLanguage
        );
    }


    /**
     * @throws ExceptionInterface
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Doit renvoyer un tableau qui contient les éléments hydratés.
        // Dans les métadonnées de $argument on peut récupérer les attributs
        // EntityHydratorValueResolver va se déclencher systématiquement, pas forcément
        // parce qu'on a annoté qq chose. On doit donc tester.
        // Le [0] récupère seulement le premier élément (celui sous de #[MapHydratedEntity()])

        $attribute = $argument->getAttributes(MapHydratedEntity::class, ArgumentMetadata::IS_INSTANCEOF)[0] ?? null;

        // Si ce n'est pas un MapHydratedEntity ce n'est pas à ce value resolver de se déclencher.
        if (!($attribute instanceof MapHydratedEntity)) {
            return [];
        }

        // À cette étape ce value resolver a bien été déclenché et on a un Post vide.
        // On va maintenant récupérer le contenu de l'entité dans la DB, avec l'EntityValueResolver
        // branché au MapEntity déjà présent dans Symfony.
        $entity = $this->entityValueResolver->resolve($request, $argument)[0] ?? null;

        // À ce stade, j'ai pu récupérer le contenu du post, je vais pouvoir greffer la logique
        // d'hydratation de cette entité à partir de la requête.

        if (!$entity || $entity::class !== $argument->getType()) {
            throw new NotFoundHttpException("'%s' object not found by '%s'", $argument->getType(), self::class);
        }

        $entity = $this->serializer->deserialize(
            $request->getContent(),
            $entity::class,
            $request->getContentTypeFormat(),
            [
                'groups' => $attribute->groups,
                AbstractNormalizer::OBJECT_TO_POPULATE => $entity,
            ],
        );

        $violations = $this->validator->validate($entity, $attribute->validationGroups);

        // D'où vient cet exemple de code ?
        if ($violations->count()) {
            throw HttpException::fromStatusCode(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                implode("\n", array_map(fn ($e) => $e->getMessage(), iterator_to_array($violations))),
                new ValidationFailedException($entity, $violations)
            );
        }

        return [
            $entity
        ];
    }
}
