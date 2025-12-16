<?php

namespace App\Security\Voter;

use App\Entity\Recipe;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class RecipeVoter extends Voter
{
    public const string CREATE = 'RECIPE_CREATE';
    public const string EDIT = 'RECIPE_EDIT';
    public const string LIST = 'RECIPE_LIST';
    public const string VIEW = 'RECIPE_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        // replace with your own logic
        // https://symfony.com/doc/current/security/voters.html

        return in_array($attribute,[self::CREATE, self::LIST])
            || ((in_array($attribute,[self::EDIT, self::VIEW])
            && $subject instanceof Recipe));
    }

    /**
     * @param Recipe|null $subject
     */
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // if the user is anonymous, do not grant access
        if (!$user instanceof User) {
            return false;
        }

        // ... (check conditions and return true to grant permission) ...
        switch ($attribute) {
            case self::EDIT:
                // logic to determine if the user can EDIT
                // return true or false
                return $subject->getCreatedBy()->getId() === $user->getId();
            case self::CREATE:
            case self::LIST:
            case self::VIEW:
                // logic to determine if the user can VIEW
                // return true or false
                return true;
        }

        return false;
    }
}
