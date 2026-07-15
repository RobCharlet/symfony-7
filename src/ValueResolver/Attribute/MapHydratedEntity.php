<?php

/**
 * Attribute to map a hydrated entity using the EntityHydratorValueResolver.
 *
 * This attribute can be used on controller method parameters to resolve and map
 * an entity automatically, with optional validation group settings.
 *
 * @package App\ValueResolver\Attribute
 */
namespace App\ValueResolver\Attribute;

use App\ValueResolver\EntityHydratorValueResolver;
use Symfony\Component\HttpKernel\Attribute\ValueResolver;
use Symfony\Component\Validator\Constraints\GroupSequence;

#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class MapHydratedEntity extends ValueResolver
{
    public function __construct(
        public readonly array $groups = [],
        public readonly string|GroupSequence|array|null $validationGroups = null,

    )
    {
        parent::__construct(EntityHydratorValueResolver::class);
    }
}
