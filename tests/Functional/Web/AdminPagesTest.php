<?php

declare(strict_types=1);

namespace App\Tests\Functional\Web;

use App\Entity\Country;
use App\Entity\News;
use App\Entity\Player;
use App\Entity\Score;
use App\Entity\Strat;
use App\Entity\User;
use App\Entity\Zone;
use PHPUnit\Framework\Attributes\DataProvider;

class AdminPagesTest extends AbstractWebTestCase
{
    #[DataProvider('providePages')]
    public function testPageIsDisplayed(string $url): void
    {
        $this->loginAs('admin');

        $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function providePages(): iterable
    {
        $urls = [
            '/admin/countries',
            '/admin/countries/add',
            '/admin/news',
            '/admin/news/add',
            '/admin/players',
            '/admin/players/add',
            '/admin/scores',
            '/admin/strats',
            '/admin/strats/add',
            '/admin/zones',
        ];

        foreach ($urls as $url) {
            yield $url => [$url];
        }
    }

    /**
     * @param class-string<Country|News|Player|Score|Strat|Zone> $class
     */
    #[DataProvider('provideEditPages')]
    public function testEditPageIsDisplayed(string $section, string $class): void
    {
        $this->loginAs('admin');

        $this->client->request('GET', sprintf('/admin/%s/%d/edit', $section, $this->findFixture($class)->getId()));

        $this->assertResponseIsSuccessful();
    }

    /**
     * @return iterable<string, array{string, class-string<Country|News|Player|Score|Strat|Zone>}>
     */
    public static function provideEditPages(): iterable
    {
        yield 'country' => ['countries', Country::class];
        yield 'news' => ['news', News::class];
        yield 'player' => ['players', Player::class];
        yield 'score' => ['scores', Score::class];
        yield 'strat' => ['strats', Strat::class];
        yield 'zone' => ['zones', Zone::class];
    }

    public function testScoreAddPageIsDisplayed(): void
    {
        $this->loginAs('admin');

        $zone = $this->findFixture(Zone::class);
        $this->client->request('GET', sprintf('/admin/scores/add/?zone_id=%d', $zone->getId()));

        $this->assertResponseIsSuccessful();
    }

    public function testUserPagesAreDisplayedToSuperAdmin(): void
    {
        $this->loginAs('superadmin');

        $user = $this->findFixture(User::class);

        foreach (['/admin/users', '/admin/users/add', sprintf('/admin/users/%d/edit', $user->getId())] as $url) {
            $this->client->request('GET', $url);
            $this->assertResponseIsSuccessful($url);
        }
    }

    public function testUserPagesAreForbiddenToAdmin(): void
    {
        $this->loginAs('admin');

        $this->client->request('GET', '/admin/users');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/scores');

        $this->assertResponseRedirects('/login');
    }
}
