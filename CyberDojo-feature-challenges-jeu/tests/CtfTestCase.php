<?php

namespace App\Tests;

use Doctrine\Bundle\FixturesBundle\Loader\SymfonyFixturesLoader;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Psr\Cache\CacheItemPoolInterface;

/** Base des tests fonctionnels : schéma SQLite à jour, fixtures rechargées et limiteur réinitialisé. */
abstract class CtfTestCase extends WebTestCase
{
    private static bool $schemaReady = false;

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $container = static::getContainer();

        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        /** @var SymfonyFixturesLoader $loader */
        $loader = $container->get('doctrine.fixtures.loader');

        $purger = new ORMPurger($em);
        $executor = new ORMExecutor($em, $purger);
        $purger->purge();

        if (!self::$schemaReady) {
            $metadata = $em->getMetadataFactory()->getAllMetadata();
            (new SchemaTool($em))->updateSchema($metadata, true);
            self::$schemaReady = true;
        }

        $executor->execute($loader->getFixtures(), false);
        $em->clear();

        if ($container->has('cache.rate_limiter')) {
            /** @var CacheItemPoolInterface $cache */
            $cache = $container->get('cache.rate_limiter');
            $cache->clear();
        }
    }

    protected function user(string $email): object
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(\App\Entity\User::class)->findOneBy(['email' => $email]);
        self::assertNotNull($user, sprintf('Utilisateur de test introuvable : %s', $email));

        return $user;
    }

    protected function login(string $email): void
    {
        $this->client->loginUser($this->user($email));
    }
}
