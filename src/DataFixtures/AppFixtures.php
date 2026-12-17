<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Car;
use App\Entity\Country;
use App\Entity\News;
use App\Entity\Player;
use App\Entity\Score;
use App\Entity\Star;
use App\Entity\Strat;
use App\Entity\Zone;
use App\Enum\Frequency;
use App\Enum\GlitchType;
use App\Enum\Platform;
use App\Enum\ProofType;
use App\Enum\Version;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Minimal consistent data set: one zone, two ranked players.
 */
class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $country = new Country();
        $country->setName('Germany');
        $country->setNameUrl('Germany');
        $country->setAbr('GER');
        $country->setIso('de');
        $manager->persist($country);

        $car = new Car();
        $car->setName('Muscle');
        $manager->persist($car);

        $zone = new Zone();
        $zone->setName('Test Zone');
        $zone->setPs2(true);
        $zone->setDmgWrKnown(true);
        $zone->setDescription('Zone used by the fixtures.');
        $zone->setBestDamage('1000000');
        $zone->setBestMulti('4');
        $zone->setBestTotal('4000000');
        $zone->setGlitch('Sink');
        $zone->setTop25Channel('');
        $zone->setBestVidsChannel('');
        $zone->setForum('');
        $manager->persist($zone);

        foreach ([1 => '500000', 2 => '1000000', 3 => '2000000', 4 => '3000000', 5 => '3500000'] as $nbStars => $value) {
            $star = new Star();
            $star->setZone($zone);
            $star->setNbStars($nbStars);
            $star->setScore($value);
            $manager->persist($star);
        }

        $strat = new Strat();
        $strat->setName('Test Strat');
        $strat->setZone($zone);
        $strat->setDescription('Strat used by the fixtures.');
        $strat->setBestDamage('1000000');
        $strat->setBestMulti('4');
        $strat->setBestTotal('4000000');
        $strat->addCar($car);
        $manager->persist($strat);

        $alice = $this->createPlayer('Alice', $country, 1, '4000000', '29.033', '0.2', '3.33');
        $bob = $this->createPlayer('Bob', $country, 2, '2000000', '29.067', '0.1', '1.67');
        $manager->persist($alice);
        $manager->persist($bob);

        $worldRecord = $this->createScore($alice, $zone, $car, $strat, '4000000', GlitchType::NONE);
        $worldRecord->setPrEntry(true);
        $worldRecord->setFormerWr(true);
        $worldRecord->setChartRank(1);
        $worldRecord->setBestRank(1);
        $worldRecord->setPercentWr('100.00');
        $worldRecord->setStars(5);
        $manager->persist($worldRecord);

        $second = $this->createScore($bob, $zone, $car, $strat, '2000000', GlitchType::NONE);
        $second->setPrEntry(true);
        $second->setChartRank(2);
        $second->setBestRank(2);
        $second->setPercentWr('50.00');
        $second->setStars(2);
        $manager->persist($second);

        // Non-rankable scores, displayed in their own zone tables
        foreach ([GlitchType::FREEZE, GlitchType::SINK] as $glitch) {
            $score = $this->createScore($bob, $zone, $car, $strat, '3000000', $glitch);
            $score->setPercentWr('75.00');
            $score->setStars(3);
            $manager->persist($score);
        }

        $news = new News();
        $news->setContent('<p>Welcome to World Crash Rankings</p>');
        $manager->persist($news);

        $manager->flush();
    }

    private function createPlayer(
        string $name,
        Country $country,
        int $rank,
        string $total,
        string $avgPos,
        string $avgStars,
        string $avgPercent,
    ): Player {
        $player = new Player();
        $player->setName($name);
        $player->setNameUrl($name);
        $player->setCountry($country);
        $player->setTotal($total);
        $player->setAvgPos($avgPos);
        $player->setAvgStars($avgStars);
        $player->setAvgPercent($avgPercent);
        $player->setTotalRank($rank);
        $player->setAvgPosRank($rank);
        $player->setAvgStarsRank($rank);
        $player->setAvgPercentRank($rank);

        return $player;
    }

    private function createScore(
        Player $player,
        Zone $zone,
        Car $car,
        Strat $strat,
        string $value,
        GlitchType $glitch,
    ): Score {
        $score = new Score();
        $score->setPlayer($player);
        $score->setZone($zone);
        $score->setCar($car);
        $score->setStrat($strat);
        $score->setScore($value);
        $score->setDamage('1000000');
        $score->setMulti('4');
        $score->setGlitch($glitch);
        $score->setPlatform(Platform::GC);
        $score->setVersion(Version::PAL);
        $score->setFreq(Frequency::HZ_60);
        $score->setProofType(ProofType::LIVE);
        $score->setProofLink('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        $score->setRegistration(new \DateTime('2026-01-02 12:00:00'));
        $score->setRealisation(new \DateTime('2026-01-01'));

        return $score;
    }
}
