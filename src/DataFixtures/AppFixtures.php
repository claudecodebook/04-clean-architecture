<?php

namespace App\DataFixtures;

use App\Entity\Product;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Fixtures para cargar datos iniciales en la base de datos
 *
 * Para ejecutar: php bin/console doctrine:fixtures:load
 */
class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Crear 2 usuarios
        $user1 = new User();
        $user1->setEmail('john@example.com');
        $user1->setName('John Doe');
        $user1->setCountry('ES');
        $manager->persist($user1);

        $user2 = new User();
        $user2->setEmail('jane@example.com');
        $user2->setName('Jane Smith');
        $user2->setCountry('FR');
        $manager->persist($user2);

        // Crear 5 productos
        $product1 = new Product();
        $product1->setName('Laptop Dell XPS 15');
        $product1->setPrice('1299.99');
        $product1->setStock(25);
        $product1->setCategory('Electronics');
        $manager->persist($product1);

        $product2 = new Product();
        $product2->setName('Wireless Mouse Logitech');
        $product2->setPrice('29.99');
        $product2->setStock(150);
        $product2->setCategory('Electronics');
        $manager->persist($product2);

        $product3 = new Product();
        $product3->setName('Clean Code by Robert Martin');
        $product3->setPrice('42.50');
        $product3->setStock(80);
        $product3->setCategory('Books');
        $manager->persist($product3);

        $product4 = new Product();
        $product4->setName('Mechanical Keyboard RGB');
        $product4->setPrice('89.99');
        $product4->setStock(60);
        $product4->setCategory('Electronics');
        $manager->persist($product4);

        $product5 = new Product();
        $product5->setName('Domain-Driven Design by Eric Evans');
        $product5->setPrice('54.99');
        $product5->setStock(45);
        $product5->setCategory('Books');
        $manager->persist($product5);

        $manager->flush();

        echo "✅ Fixtures loaded successfully!\n";
        echo "   - 2 users created\n";
        echo "   - 5 products created\n";
    }
}
