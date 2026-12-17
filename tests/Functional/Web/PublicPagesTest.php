<?php

declare(strict_types=1);

namespace App\Tests\Functional\Web;

use App\Entity\Player;
use App\Entity\Zone;
use PHPUnit\Framework\Attributes\DataProvider;

class PublicPagesTest extends AbstractWebTestCase
{
    #[DataProvider('providePages')]
    public function testPageIsDisplayed(string $url): void
    {
        $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function providePages(): iterable
    {
        $urls = [
            '/',
            '/login',
            '/health',
            '/players',
            '/player/Alice',
            '/player/Alice/info',
            '/player/Alice/lastadded',
            '/player/Alice/lastachieved',
            '/vs/Alice/Bob',
            '/country/Germany',
            '/rankings/total',
            '/rankings/ap',
            '/rankings/stars',
            '/rankings/percent',
            '/scores/lastadded',
            '/scores/lastachieved',
            '/zones',
            '/videos',
            '/videos/nonglitch',
            '/videos/damage',
            '/videos/multi',
            '/videos/live',
            '/videos/ps2',
            '/videos/xbox50',
            '/videos/xbox60',
            '/videos/gc50',
            '/videos/gc60',
        ];

        foreach ($urls as $url) {
            yield $url => [$url];
        }
    }

    #[DataProvider('provideZonePages')]
    public function testZonePageIsDisplayed(string $suffix): void
    {
        $zone = $this->findFixture(Zone::class);

        $this->client->request('GET', sprintf('/zone%d%s', $zone->getId(), $suffix));

        $this->assertResponseIsSuccessful();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideZonePages(): iterable
    {
        yield 'index' => [''];
        yield 'info' => ['/info'];
        yield 'strats' => ['/strats'];
        yield 'videos' => ['/videos'];
    }

    public function testPlayerIdRedirectsToPlayerPage(): void
    {
        $player = $this->findFixture(Player::class);

        $this->client->request('GET', sprintf('/player-id/%d', $player->getId()));

        $this->assertResponseRedirects('/player/' . $player->getNameUrl());
    }

    public function testUnknownPlayerReturnsNotFound(): void
    {
        $this->client->request('GET', '/player/unknown');

        $this->assertResponseStatusCodeSame(404);
    }
}
