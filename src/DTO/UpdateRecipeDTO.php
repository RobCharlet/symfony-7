<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

readonly class UpdateRecipeDTO
{
    public function __construct(
        #[Assert\Length(min: 5, max: 255)]
        public ?string $title = null,

        #[Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Le slug doit être en minuscules avec des tirets')]
        public ?string $slug = null,

        #[Assert\Length(min: 10)]
        public ?string $content = null,

        #[Assert\Positive]
        #[Assert\LessThan(1440)]
        public ?int $duration = null,

        public ?int $categoryId = null,
    ) {}
}