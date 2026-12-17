<?php

declare(strict_types=1);

namespace App\Tests\Functional\Web;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Relies on the fixtures loaded by "make db-test".
 */
abstract class AbstractWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
    }

    protected function loginAs(string $username): void
    {
        $user = $this->getEntityManager()->getRepository(User::class)->findOneBy(['username' => $username]);
        self::assertNotNull($user, sprintf('No user "%s" found, run "make db-test" first.', $username));

        $this->client->loginUser($user);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function findFixture(string $class): object
    {
        $entity = $this->getEntityManager()->getRepository($class)->findOneBy([]);
        self::assertNotNull($entity, sprintf('No %s found, run "make db-test" first.', $class));

        return $entity;
    }

    private function getEntityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}
