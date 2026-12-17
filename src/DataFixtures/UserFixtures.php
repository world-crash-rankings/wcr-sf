<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $manager->persist($this->createUser('admin', 'admin123', 'ROLE_ADMIN'));
        $manager->persist($this->createUser('superadmin', 'superadmin123', 'ROLE_SUPER_ADMIN'));

        $manager->flush();
    }

    private function createUser(string $username, string $password, string $role): User
    {
        $user = new User();
        $user->setEmail($username . '@wcr.local');
        $user->setUsername($username);
        $user->setRoles([$role]);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        return $user;
    }
}
