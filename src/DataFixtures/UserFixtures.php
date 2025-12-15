<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public const string ADMIN = 'ADMIN_USER';

    public function __construct(
        private readonly UserPasswordHasherInterface $userPasswordHasher,
    )
    {
    }

    public function load(ObjectManager $manager): void
    {
        // $product = new Product();
        // $manager->persist($product);

        $user = new User();
        $user->setUsername('fixture')
            ->setEmail('fixture@fixture.com')
            ->setPassword($this->userPasswordHasher->hashPassword($user, 'fixture'))
            ->setRoles(['ROLE_ADMIN'])
            ->setIsVerified(true)
        ;
        $this->addReference(self::ADMIN, $user);
        $manager->persist($user);

        for ($i = 0; $i <= 10; $i++) {
            $user = new User();
            $user->setUsername("user{$i}");
            $user->setEmail("user{$i}@example.com");
            $user->setPassword($this->userPasswordHasher->hashPassword($user, '0000'));
            $user->setRoles(['ROLE_USER']);
            $this->addReference("USER{$i}", $user);

            $manager->persist($user);
        }

        $manager->flush();
    }
}
