<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\Queue;
use Maze\Ring;

/**
 * Three mazes unless a test says otherwise: a (2011), b (2012), c (2015),
 * each last featured the day it was made, as the 152 real ones start.
 */
class MazeQueueTest extends Unit
{
    private \PDO $pdo;

    protected function _before(): void
    {
        $this->pdo = MazeTables::sqlite();
        MazeTables::add($this->pdo, 2011, 'a', '2011-03-29 09:12:15', '2011-03-29 09:12:15');
        MazeTables::add($this->pdo, 2012, 'b', '2012-07-17 00:10:58', '2012-07-17 00:10:58');
        MazeTables::add($this->pdo, 2015, 'c', '2015-07-28 15:09:40', '2015-07-28 15:09:40');
    }

    private function at(string $when): Queue
    {
        return new Queue($this->pdo, new \DateTimeImmutable($when, new \DateTimeZone('UTC')));
    }

    private function todayAt(string $when): string
    {
        $maze = $this->at($when)->today();
        $this->assertNotNull($maze);
        return $maze->slug;
    }

    private function stampOf(string $slug): ?string
    {
        foreach (MazeTables::rows($this->pdo) as $row) {
            if ($row['slug'] === $slug) {
                return is_string($row['last_featured_at']) ? $row['last_featured_at'] : null;
            }
        }
        $this->fail("No maze $slug");
    }

    /**
     * @return list<string>
     */
    private function ringAt(string $when): array
    {
        return array_map(static fn(\Maze\Maze $maze): string => $maze->slug, $this->at($when)->inRingOrder());
    }

    /**
     * @return array<string, string> slug => "prev next"
     */
    private function neighbours(): array
    {
        $mazes = $this->at('2026-12-01 00:00:00')->inRingOrder();
        $ring = new Ring($mazes);
        $neighbours = [];
        foreach ($mazes as $maze) {
            $neighbours[$maze->slug] = $ring->prev($maze)->slug . ' ' . $ring->next($maze)->slug;
        }
        ksort($neighbours);
        return $neighbours;
    }

    public function testFirstPickIsTheOldest(): void
    {
        $maze = $this->at('2026-12-01 00:10:00')->today();

        $this->assertNotNull($maze);
        $this->assertSame('a', $maze->slug);
        $this->assertSame('2026-12-01 00:10:00', $maze->last_featured_at);
        $this->assertSame('2026-12-01 00:10:00', $this->stampOf('a'));
        $this->assertSame('2012-07-17 00:10:58', $this->stampOf('b'));
    }

    public function testSameDayReturnsTheSameMaze(): void
    {
        $this->assertSame('a', $this->todayAt('2026-12-01 00:10:00'));
        $queue = $this->at('2026-12-01 01:10:00');

        $this->assertSame('a', $this->todayAt('2026-12-01 01:10:00'));
        $again = $queue->today();
        $this->assertNotNull($again);
        $this->assertSame('a', $again->slug);
        $this->assertSame('2026-12-01 00:10:00', $again->last_featured_at);
        $this->assertSame('a', $this->todayAt('2026-12-01 23:59:59'));
        $this->assertSame('2026-12-01 00:10:00', $this->stampOf('a'));
        $this->assertSame('2012-07-17 00:10:58', $this->stampOf('b'));
    }

    public function testDayStartsAndEndsAtMidnightUtc(): void
    {
        $this->assertSame('a', $this->todayAt('2026-12-01 00:00:00'));
        $this->assertSame('a', $this->todayAt('2026-12-01 23:59:59'));
        $this->assertSame('b', $this->todayAt('2026-12-02 00:00:00'));
    }

    public function testAMazeFeaturedJustBeforeMidnightIsYesterdays(): void
    {
        $this->assertSame('a', $this->todayAt('2026-11-30 23:59:30'));

        $this->assertSame('b', $this->todayAt('2026-12-01 00:00:00'));
    }

    public function testNextDayPicksTheNext(): void
    {
        $this->assertSame('a', $this->todayAt('2026-12-01 00:10:00'));
        $this->assertSame('b', $this->todayAt('2026-12-02 00:10:00'));
        $this->assertSame('2026-12-02 00:10:00', $this->stampOf('b'));
    }

    public function testDaysWithNoRunSkipNothing(): void
    {
        $this->assertSame('a', $this->todayAt('2026-12-01 00:10:00'));
        $this->assertSame('b', $this->todayAt('2026-12-09 00:10:00'));
    }

    public function testAfterTheLastComesTheFirstAgain(): void
    {
        $this->assertSame('a', $this->todayAt('2026-12-01 00:10:00'));
        $this->assertSame('b', $this->todayAt('2026-12-02 00:10:00'));
        $this->assertSame('c', $this->todayAt('2026-12-03 00:10:00'));
        $this->assertSame('a', $this->todayAt('2026-12-04 00:10:00'));
    }

    public function testNeverFeaturedGoesFirst(): void
    {
        $this->assertSame('a', $this->todayAt('2026-12-01 00:10:00'));
        MazeTables::add($this->pdo, 2026, 'd', '2026-12-01 12:00:00', null);

        $this->assertSame('d', $this->todayAt('2026-12-02 00:10:00'));
        $this->assertSame('b', $this->todayAt('2026-12-03 00:10:00'));
    }

    public function testTwoNeverFeaturedGoByCreateTimeThenId(): void
    {
        MazeTables::add($this->pdo, 2026, 'later', '2026-12-02 00:00:00', null);
        MazeTables::add($this->pdo, 2026, 'e', '2026-12-01 00:00:00', null);
        MazeTables::add($this->pdo, 2026, 'f', '2026-12-01 00:00:00', null);

        $this->assertSame('e', $this->todayAt('2026-12-03 00:10:00'));
        $this->assertSame('f', $this->todayAt('2026-12-04 00:10:00'));
        $this->assertSame('later', $this->todayAt('2026-12-05 00:10:00'));
        $this->assertSame('a', $this->todayAt('2026-12-06 00:10:00'));
    }

    public function testTieOnLastFeaturedGoesToEarlierCreateThenLowerId(): void
    {
        $this->pdo->exec('DELETE FROM mazes');
        MazeTables::add($this->pdo, 2012, 'made-later', '2012-01-01 00:00:00', '2020-01-01 00:00:00');
        MazeTables::add($this->pdo, 2011, 'g', '2011-01-01 00:00:00', '2020-01-01 00:00:00');
        MazeTables::add($this->pdo, 2011, 'h', '2011-01-01 00:00:00', '2020-01-01 00:00:00');

        $this->assertSame(['g', 'h', 'made-later'], $this->ringAt('2026-12-01 00:10:00'));
        $this->assertSame('g', $this->todayAt('2026-12-01 00:10:00'));
        $this->assertSame('h', $this->todayAt('2026-12-02 00:10:00'));
        $this->assertSame('made-later', $this->todayAt('2026-12-03 00:10:00'));
    }

    public function testDayIsUtc(): void
    {
        $this->assertSame('a', $this->todayAt('2026-11-30 23:00:00'));

        $adelaide = new \DateTimeImmutable('2026-12-01 09:00:00', new \DateTimeZone('+10:30'));
        $maze = new Queue($this->pdo, $adelaide)->today();

        $this->assertNotNull($maze);
        $this->assertSame('a', $maze->slug);
        $this->assertSame('2026-11-30 23:00:00', $this->stampOf('a'));
    }

    public function testStampIsWrittenInUtc(): void
    {
        $adelaide = new \DateTimeImmutable('2026-12-01 09:00:00', new \DateTimeZone('+10:30'));

        new Queue($this->pdo, $adelaide)->today();

        $this->assertSame('2026-11-30 22:30:00', $this->stampOf('a'));
    }

    public function testTwoStampsOnOneDayGiveTheLaterOne(): void
    {
        $this->pdo->exec("UPDATE mazes SET last_featured_at = '2026-12-01 03:00:00' WHERE slug = 'b'");
        $this->pdo->exec("UPDATE mazes SET last_featured_at = '2026-12-01 05:00:00' WHERE slug = 'c'");

        $this->assertSame('c', $this->todayAt('2026-12-01 06:00:00'));
        $this->assertSame('2011-03-29 09:12:15', $this->stampOf('a'));
    }

    public function testFeaturedTodayOnlyLooks(): void
    {
        $before = MazeTables::rows($this->pdo);

        $this->assertNull($this->at('2026-12-01 00:10:00')->featuredToday());
        $this->assertSame($before, MazeTables::rows($this->pdo));

        $this->assertSame('a', $this->todayAt('2026-12-01 00:10:00'));
        $featured = $this->at('2026-12-01 20:00:00')->featuredToday();
        $this->assertNotNull($featured);
        $this->assertSame('a', $featured->slug);
        $this->assertNull($this->at('2026-12-02 00:00:00')->featuredToday());
    }

    public function testNoMazesGivesNull(): void
    {
        $this->pdo->exec('DELETE FROM mazes');

        $this->assertNull($this->at('2026-12-01 00:10:00')->today());
        $this->assertSame([], $this->at('2026-12-01 00:10:00')->inRingOrder());
    }

    public function testRingOrderPutsNeverFeaturedLast(): void
    {
        MazeTables::add($this->pdo, 2026, 'new-b', '2026-12-02 00:00:00', null);
        MazeTables::add($this->pdo, 2026, 'new-a', '2026-12-01 00:00:00', null);

        $this->assertSame(['a', 'b', 'c', 'new-a', 'new-b'], $this->ringAt('2026-12-03 00:00:00'));
    }

    public function testRingOrderIsByLastFeatured(): void
    {
        $this->assertSame('a', $this->todayAt('2026-12-01 00:10:00'));

        $this->assertSame(['b', 'c', 'a'], $this->ringAt('2026-12-01 00:20:00'));
    }

    public function testFeaturingOnlyRotatesTheRing(): void
    {
        MazeTables::add($this->pdo, 2026, 'd', '2026-11-30 00:00:00', null);
        $before = $this->neighbours();

        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05'] as $day) {
            $this->at("$day 00:10:00")->today();
            $this->assertSame($before, $this->neighbours(), $day);
        }
    }
}
