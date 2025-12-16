<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Recipe;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use FakerRestaurant\Provider\fr_FR\Restaurant;
use Symfony\Component\String\Slugger\SluggerInterface;

class RecipeFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private SluggerInterface $slugger,
    )
    {
    }

    public function load(ObjectManager $manager): void
    {
        // $product = new Product();
        // $manager->persist($product);

        $faker = Factory::create('fr_FR');
        $faker->addProvider(new Restaurant($faker));

        $categoryTitles = [
            'entrée',
            'plat principal',
            'Fromages',
            'Desserts'
        ];

        foreach ($categoryTitles as $categoryTitle) {
            $category = new Category()
                ->setName($categoryTitle)
                ->setSlug(strtolower($this->slugger->slug($categoryTitle)))
                ->setUpdatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-1 year', 'now')))
                ->setCreatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-1 year', 'now')))
            ;

            $manager->persist($category);

            $this->addReference($categoryTitle, $category);
        }

        for ($i = 0; $i < 10; $i++) {
            $title = $faker->unique()->foodName();

            $recipe = new Recipe()
                ->setTitle($title)
                ->setSlug(strtolower($this->slugger->slug($title, '-')))
                ->setUpdatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-1 year', 'now')))
                ->setCreatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-1 year', 'now')))
                ->setContent($faker->paragraphs(5, true))
                ->setDuration($faker->numberBetween(2, 60))
                ->setCategory($this->getReference($faker->randomElement($categoryTitles), Category::class))
                ->setUser($this->getReference('USER' . $faker->numberBetween(0, 10), User::class))
            ;
            $manager->persist($recipe);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }
}
