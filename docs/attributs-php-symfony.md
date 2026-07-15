# Les Attributs PHP et Symfony - Guide Complet

> Cette fiche complète la documentation sur les Value Resolvers en expliquant en profondeur le système d'attributs PHP et leur utilisation dans Symfony.

---

## 1. Les Attributs PHP - Origine et Fondamentaux

### Histoire

Les attributs PHP ont été introduits en **PHP 8.0** (novembre 2020). Ils remplacent le système d'annotations DocBlock qui nécessitait des bibliothèques tierces comme `doctrine/annotations`.

**Avant PHP 8.0 (annotations DocBlock) :**
```php
/**
 * @Route("/api/posts", methods={"GET"})
 * @IsGranted("ROLE_USER")
 */
public function index(): Response
```

**Depuis PHP 8.0 (attributs natifs) :**
```php
#[Route('/api/posts', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function index(): Response
```

### Syntaxe

```php
#[NomAttribut]                           // Sans paramètres
#[NomAttribut('valeur')]                 // Un paramètre positionnel
#[NomAttribut(param1: 'val', param2: 42)] // Paramètres nommés
#[Attr1, Attr2]                          // Attributs multiples sur une ligne
```

### Cibles possibles

Un attribut peut être appliqué à différents éléments du code :

| Cible | Flag | Exemple |
|-------|------|---------|
| Classe | `Attribute::TARGET_CLASS` | `#[Entity]` sur une classe |
| Méthode | `Attribute::TARGET_METHOD` | `#[Route]` sur une méthode |
| Propriété | `Attribute::TARGET_PROPERTY` | `#[Column]` sur une propriété |
| Paramètre | `Attribute::TARGET_PARAMETER` | `#[MapEntity]` sur un argument |
| Constante de classe | `Attribute::TARGET_CLASS_CONSTANT` | Sur une constante |
| Fonction | `Attribute::TARGET_FUNCTION` | Sur une fonction |
| Tous | `Attribute::TARGET_ALL` | Partout (défaut) |

### Flags de répétition

```php
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class MyAttribute {}
```

- `IS_REPEATABLE` : Permet d'appliquer l'attribut plusieurs fois sur le même élément

### Tableau récapitulatif des flags

| Flag | Valeur | Description |
|------|--------|-------------|
| `TARGET_CLASS` | 1 | Applicable aux classes |
| `TARGET_FUNCTION` | 2 | Applicable aux fonctions |
| `TARGET_METHOD` | 4 | Applicable aux méthodes |
| `TARGET_PROPERTY` | 8 | Applicable aux propriétés |
| `TARGET_CLASS_CONSTANT` | 16 | Applicable aux constantes de classe |
| `TARGET_PARAMETER` | 32 | Applicable aux paramètres |
| `TARGET_ALL` | 63 | Applicable partout |
| `IS_REPEATABLE` | 64 | Peut être répété sur le même élément |

---

## 2. Fonctionnement technique - Reflection API

### Les attributs sont des métadonnées

Les attributs sont stockés dans le **bytecode PHP** compilé. Ils ne sont pas exécutés automatiquement - c'est au code applicatif de les lire via la **Reflection API**.

### Lecture via Reflection

```php
// Lire les attributs d'une classe
$reflection = new ReflectionClass(Post::class);
$attributes = $reflection->getAttributes();

// Lire les attributs d'une méthode
$method = new ReflectionMethod(PostController::class, 'show');
$attributes = $method->getAttributes();

// Lire les attributs d'un paramètre
$method = new ReflectionMethod(PostController::class, 'show');
$parameters = $method->getParameters();
foreach ($parameters as $param) {
    $attributes = $param->getAttributes();
}
```

### Méthodes clés

| Méthode | Description |
|---------|-------------|
| `getAttributes()` | Retourne un tableau de `ReflectionAttribute` |
| `getAttributes(NomClasse::class)` | Filtre par type d'attribut |
| `getAttribute()->getName()` | Nom de la classe d'attribut |
| `getAttribute()->getArguments()` | Arguments passés à l'attribut |
| `getAttribute()->newInstance()` | Instancie l'attribut (exécute le constructeur) |

### Exemple complet de lecture manuelle

```php
<?php

#[\Attribute(\Attribute::TARGET_PARAMETER)]
class MonAttribut
{
    public function __construct(
        public readonly string $message,
        public readonly int $priority = 0
    ) {}
}

class MonController
{
    public function action(
        #[MonAttribut(message: 'Hello', priority: 10)]
        string $param
    ): void {}
}

// Lecture de l'attribut
$method = new ReflectionMethod(MonController::class, 'action');
$params = $method->getParameters();

foreach ($params as $param) {
    $attributes = $param->getAttributes(MonAttribut::class);

    foreach ($attributes as $attr) {
        // Instancier l'attribut pour accéder à ses propriétés
        $instance = $attr->newInstance();

        echo $instance->message;   // "Hello"
        echo $instance->priority;  // 10
    }
}
```

---

## 3. Les Attributs Symfony courants

### Tableau récapitulatif

| Attribut | Rôle | Package |
|----------|------|---------|
| `#[Route]` | Définir les routes HTTP | `symfony/routing` |
| `#[MapRequestPayload]` | Désérialiser le body JSON/XML en objet | `symfony/http-kernel` |
| `#[MapQueryString]` | Mapper les query parameters en objet | `symfony/http-kernel` |
| `#[MapEntity]` | Résoudre une entité Doctrine depuis la route | `doctrine/doctrine-bundle` |
| `#[ValueResolver]` | Lier un paramètre à un resolver spécifique | `symfony/http-kernel` |
| `#[Groups]` | Définir les groupes de sérialisation | `symfony/serializer` |
| `#[Ignore]` | Ignorer une propriété lors de la sérialisation | `symfony/serializer` |
| `#[SerializedName]` | Renommer une propriété en JSON | `symfony/serializer` |
| `#[IsGranted]` | Vérifier les permissions | `symfony/security-bundle` |
| `#[Cache]` | Configurer le cache HTTP | `symfony/http-kernel` |
| `#[Template]` | Spécifier le template Twig | `sensio/framework-extra-bundle` |

### Exemples d'utilisation

```php
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\Serializer\Attribute\Groups;

class PostController extends AbstractController
{
    #[Route('/api/posts/{id}', name: 'api.posts.show', methods: ['GET'])]
    public function show(
        #[MapEntity(id: 'id')]
        Post $post
    ): JsonResponse {
        return $this->json($post, context: ['groups' => ['post:read']]);
    }

    #[Route('/api/posts', name: 'api.posts.create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload(validationGroups: ['create'])]
        PostDTO $dto
    ): JsonResponse {
        // $dto est automatiquement désérialisé et validé
    }
}
```

---

## 4. Créer un Attribut personnalisé - Étapes

### Étape 1 : Créer la classe d'attribut

```php
<?php

namespace App\Attribute;

#[\Attribute(\Attribute::TARGET_PARAMETER)]
class MonAttributPersonnalise
{
    public function __construct(
        public readonly string $option1 = 'default',
        public readonly bool $option2 = false,
    ) {}
}
```

### Étape 2 : Définir le ciblage

Le ciblage dépend de l'usage :
- `TARGET_PARAMETER` pour les Value Resolvers (attributs sur les arguments de méthode)
- `TARGET_METHOD` pour les intercepteurs de méthode
- `TARGET_CLASS` pour la configuration de classe
- `TARGET_PROPERTY` pour les contraintes sur propriétés

### Étape 3 : Pour les Value Resolvers - Étendre ValueResolver

Symfony fournit la classe de base `ValueResolver` qui simplifie la création d'attributs pour les resolvers :

```php
<?php

namespace App\ValueResolver\Attribute;

use App\ValueResolver\MonValueResolver;
use Symfony\Component\HttpKernel\Attribute\ValueResolver;

#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class MonAttribut extends ValueResolver
{
    public function __construct(
        public readonly array $groups = [],
        public readonly ?string $format = null,
    ) {
        // Lie cet attribut au resolver spécifique
        parent::__construct(MonValueResolver::class);
    }
}
```

### Étape 4 : Créer le Value Resolver associé

```php
<?php

namespace App\ValueResolver;

use App\ValueResolver\Attribute\MonAttribut;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

final readonly class MonValueResolver implements ValueResolverInterface
{
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Récupérer l'attribut
        $attr = $argument->getAttributes(
            MonAttribut::class,
            ArgumentMetadata::IS_INSTANCEOF
        )[0] ?? null;

        if (!$attr instanceof MonAttribut) {
            return []; // Ce n'est pas pour nous
        }

        // Logique de résolution...
        $result = $this->processRequest($request, $attr);

        return [$result];
    }
}
```

---

## 5. Analyse de l'implémentation MapHydratedEntity

### Le fichier MapHydratedEntity.php

```php
<?php

namespace App\ValueResolver\Attribute;

use App\ValueResolver\EntityHydratorValueResolver;
use Symfony\Component\HttpKernel\Attribute\ValueResolver;
use Symfony\Component\Validator\Constraints\GroupSequence;

#[\Attribute(\Attribute::TARGET_PARAMETER)]  // ① Cible : paramètres de méthode
final class MapHydratedEntity extends ValueResolver  // ② Étend ValueResolver de Symfony
{
    public function __construct(
        public readonly array $groups = [],  // ③ Groupes de désérialisation
        public readonly string|GroupSequence|array|null $validationGroups = null,  // ④ Groupes de validation
    )
    {
        parent::__construct(EntityHydratorValueResolver::class);  // ⑤ Lie au resolver
    }
}
```

**Explications ligne par ligne :**

| # | Ligne | Explication |
|---|-------|-------------|
| ① | `#[\Attribute(...TARGET_PARAMETER)]` | Cet attribut ne peut être utilisé que sur des paramètres de méthode |
| ② | `extends ValueResolver` | Hérite de la classe Symfony qui gère la liaison attribut ↔ resolver |
| ③ | `$groups` | Permet de spécifier les groupes de sérialisation pour le deserialize |
| ④ | `$validationGroups` | Permet de spécifier les groupes de validation (supporte GroupSequence) |
| ⑤ | `parent::__construct(...)` | Indique à Symfony quel ValueResolver utiliser pour cet attribut |

### Le fichier EntityHydratorValueResolver.php

```php
<?php

namespace App\ValueResolver;

use App\ValueResolver\Attribute\MapHydratedEntity;
use Symfony\Bridge\Doctrine\ArgumentResolver\EntityValueResolver;
// ... autres imports

final readonly class EntityHydratorValueResolver implements ValueResolverInterface
{
    private readonly EntityValueResolver $entityValueResolver;

    public function __construct(
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
        ManagerRegistry $managerRegistry,
        ?ExpressionLanguage $expressionLanguage = null,
    )
    {
        // ① Crée une instance de l'EntityValueResolver de Doctrine
        $this->entityValueResolver = new EntityValueResolver(
            $managerRegistry,
            $expressionLanguage
        );
    }

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // ② Récupère l'attribut MapHydratedEntity s'il existe
        $attribute = $argument->getAttributes(
            MapHydratedEntity::class,
            ArgumentMetadata::IS_INSTANCEOF
        )[0] ?? null;

        // ③ Si pas d'attribut, on ne traite pas (retourne tableau vide)
        if (!($attribute instanceof MapHydratedEntity)) {
            return [];
        }

        // ④ Utilise EntityValueResolver pour charger l'entité depuis la DB
        $entity = $this->entityValueResolver->resolve($request, $argument)[0] ?? null;

        // ⑤ Vérifie que l'entité existe (ATTENTION: bug ici - voir correction)
        if (!$entity || $entity::class !== $argument->getType()) {
            throw new NotFoundHttpException(...);
        }

        // ⑥ Désérialise le body JSON sur l'entité existante (OBJECT_TO_POPULATE)
        $entity = $this->serializer->deserialize(
            $request->getContent(),
            $entity::class,
            $request->getContentTypeFormat(),
            [
                'groups' => $attribute->groups,
                AbstractNormalizer::OBJECT_TO_POPULATE => $entity,  // Clé du pattern!
            ],
        );

        // ⑦ Valide l'entité hydratée
        $violations = $this->validator->validate($entity, $attribute->validationGroups);

        // ⑧ Lance une exception si validation échoue (pattern HttpException)
        if ($violations->count()) {
            throw HttpException::fromStatusCode(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                implode("\n", array_map(fn ($e) => $e->getMessage(), iterator_to_array($violations))),
                new ValidationFailedException($entity, $violations)
            );
        }

        return [$entity];
    }
}
```

### Correction du bug ligne 68

**Code actuel (bugué) :**
```php
if (!$entity::class || $entity::class !== $argument->getType()) {
```

**Problème :** `$entity::class` sur un `null` provoque une erreur fatale avant même d'évaluer la condition.

**Code corrigé :**
```php
if (!$entity || $entity::class !== $argument->getType()) {
```

**Explication :** On doit d'abord vérifier que `$entity` n'est pas `null` avant d'accéder à `$entity::class`.

### Origine du pattern HttpException

Le pattern utilisé pour la gestion des erreurs de validation est directement inspiré de `MapRequestPayload` de Symfony :

```php
// Dans Symfony - RequestPayloadValueResolver.php
throw HttpException::fromStatusCode(
    $attribute->validationFailedStatusCode,
    implode("\n", array_map(static fn ($e) => $e->getMessage(), iterator_to_array($violations))),
    new ValidationFailedException($data, $violations),
);
```

Ce pattern :
1. Retourne un code HTTP approprié (422 Unprocessable Entity)
2. Fournit un message lisible avec toutes les erreurs
3. Encapsule les violations dans une `ValidationFailedException` pour un traitement ultérieur

---

## 6. Schéma du flux d'exécution

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              REQUÊTE HTTP                                    │
│                    PUT /api/posts/42  { "title": "..." }                    │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              SYMFONY KERNEL                                  │
│                         kernel.controller_arguments                          │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                           ARGUMENT RESOLVER                                  │
│    Parcourt les paramètres du contrôleur et cherche les ValueResolvers      │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                          ┌───────────┴───────────┐
                          ▼                       ▼
            ┌──────────────────────┐    ┌──────────────────────┐
            │  Autres Resolvers    │    │ EntityHydratorValue  │
            │  (ignorent $post)    │    │      Resolver        │
            └──────────────────────┘    └──────────────────────┘
                                                  │
                                                  ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  ÉTAPE 1 : Vérification de l'attribut                                       │
│  ────────────────────────────────────                                       │
│  $attribute = $argument->getAttributes(MapHydratedEntity::class)[0]         │
│  → Si pas d'attribut MapHydratedEntity, return []                           │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  ÉTAPE 2 : Chargement de l'entité depuis la DB                              │
│  ─────────────────────────────────────────────                              │
│  $entity = $entityValueResolver->resolve($request, $argument)[0]            │
│  → Utilise EntityValueResolver de Doctrine                                   │
│  → Charge Post avec id=42 depuis PostgreSQL                                  │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  ÉTAPE 3 : Vérification de l'existence                                      │
│  ────────────────────────────────────                                       │
│  if (!$entity) → throw NotFoundHttpException (404)                          │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  ÉTAPE 4 : Désérialisation sur l'entité existante                           │
│  ───────────────────────────────────────────────                            │
│  $serializer->deserialize(                                                  │
│      $request->getContent(),        // Body JSON                            │
│      Post::class,                   // Type cible                           │
│      'json',                        // Format                               │
│      [                                                                      │
│          'groups' => ['post:write'],                                        │
│          OBJECT_TO_POPULATE => $entity  // ← Clé : hydrate l'existant      │
│      ]                                                                      │
│  )                                                                          │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  ÉTAPE 5 : Validation                                                       │
│  ───────────────────                                                        │
│  $violations = $validator->validate($entity, $validationGroups)             │
│  → Si violations : throw HttpException 422 avec ValidationFailedException   │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  ÉTAPE 6 : Retour de l'entité hydratée                                      │
│  ─────────────────────────────────────                                      │
│  return [$entity]  →  Injecté dans le contrôleur                            │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              CONTRÔLEUR                                      │
│  public function update(#[MapHydratedEntity] Post $post): JsonResponse      │
│  → $post est maintenant l'entité chargée + hydratée + validée               │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## 7. Le concept clé : OBJECT_TO_POPULATE

### Pourquoi c'est important

Normalement, `deserialize()` crée un **nouvel objet**. Avec `OBJECT_TO_POPULATE`, il **met à jour un objet existant**.

### Sans OBJECT_TO_POPULATE
```php
$post = $serializer->deserialize($json, Post::class, 'json');
// → Crée un NOUVEAU Post, sans id, non géré par Doctrine
```

### Avec OBJECT_TO_POPULATE
```php
$existingPost = $entityManager->find(Post::class, 42);
$post = $serializer->deserialize($json, Post::class, 'json', [
    AbstractNormalizer::OBJECT_TO_POPULATE => $existingPost
]);
// → $post === $existingPost, mis à jour avec les données JSON
// → Toujours géré par Doctrine, prêt pour flush()
```

### Avantages pour les mises à jour (PUT/PATCH)

1. **Conserve l'identité Doctrine** : L'entité reste dans l'UnitOfWork
2. **Conserve les relations** : Les associations existantes ne sont pas perdues
3. **Fusion intelligente** : Seules les propriétés présentes dans le JSON sont mises à jour
4. **Audit trail** : Les listeners Doctrine (timestamps, etc.) fonctionnent normalement

---

## 8. Utilisation dans un contrôleur

### Exemple complet

```php
<?php

namespace App\Controller\API;

use App\Entity\Post;
use App\ValueResolver\Attribute\MapHydratedEntity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/posts', name: 'api.posts.')]
class PostController extends AbstractController
{
    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(
        #[MapHydratedEntity(
            groups: ['post:write'],
            validationGroups: ['Default', 'update']
        )]
        Post $post,
        EntityManagerInterface $em
    ): JsonResponse {
        // $post est déjà :
        // ✅ Chargé depuis la DB
        // ✅ Hydraté avec les données du body
        // ✅ Validé

        $em->flush();  // Persiste les changements

        return $this->json($post, context: ['groups' => ['post:read']]);
    }
}
```

---

## 9. Comparaison avec les alternatives Symfony

| Approche | Use Case | Avantages | Inconvénients |
|----------|----------|-----------|---------------|
| `#[MapRequestPayload]` | Créer un nouvel objet (POST) | Simple, natif Symfony | Ne gère pas les entités existantes |
| `#[MapEntity]` | Charger une entité (GET) | Simple, natif Doctrine | Pas d'hydratation du body |
| `#[MapHydratedEntity]` | Mettre à jour une entité (PUT/PATCH) | Combine les deux + validation | Custom, à maintenir |
| Approach manuelle | Cas complexes | Contrôle total | Verbeux, répétitif |

---

## Ressources

- [PHP 8 Attributes RFC](https://wiki.php.net/rfc/attributes_v2)
- [Symfony Controller Arguments](https://symfony.com/doc/current/controller.html#controller-arguments)
- [Symfony Serializer](https://symfony.com/doc/current/serializer.html)
- [Doctrine EntityValueResolver](https://symfony.com/doc/current/doctrine.html#automatically-fetching-objects-mapentity)
