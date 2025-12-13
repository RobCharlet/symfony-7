<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

readonly class CreateRecipeDTO
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le titre est obligatoire')]
        #[Assert\Length(min: 5, max: 255, minMessage: 'Le titre doit faire au moins {{ limit }} caractères')]
        public string $title,

        #[Assert\NotBlank(message: 'Le slug est obligatoire')]
        #[Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Le slug doit être en minuscules avec des tirets')]
        public string $slug,

        #[Assert\NotBlank(message: 'Le contenu est obligatoire')]
        #[Assert\Length(min: 10, minMessage: 'Le contenu doit faire au moins {{ limit }} caractères')]
        public string $content,

        #[Assert\Positive(message: 'La durée doit être un nombre positif')]
        #[Assert\LessThan(1440, message: 'La durée ne peut pas dépasser 24h (1440 minutes)')]
        public ?int $duration = null,

        public ?int $categoryId = null,
    ) {}
}