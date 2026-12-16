<?php

/*
 * This file is part of afrux/top-posters-widget.
 *
 * Copyright (c) 2021 Sami Mazouz.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Afrux\TopPosters\Tests\unit;

use Afrux\TopPosters\Rewind\MonthlyTopPosters;
use Afrux\TopPosters\Rewind\TopPosterAppearances;
use Afrux\TopPosters\Rewind\TopPosterHistoryAggregator;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;
use Mockery;
use PHPUnit\Framework\TestCase;

if (! interface_exists(\HuseyinFiliz\Rewind\Metric\RewindMetric::class)) {
    eval('namespace HuseyinFiliz\Rewind\Metric; interface RewindMetric { public function key(): string; public function requiredExtension(): ?string; public function calculate(\Flarum\User\User $user, int $year): array; }');
}

if (! interface_exists(\HuseyinFiliz\Rewind\Community\CommunityMetric::class)) {
    eval('namespace HuseyinFiliz\Rewind\Community; interface CommunityMetric { public function key(): string; public function requiredExtension(): ?string; public function calculate(int $year): array; }');
}

class RewindMetricsTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function ranks_rows_per_month_and_computes_user_appearances()
    {
        $aggregator = new TopPosterHistoryAggregator(Mockery::mock(ConnectionInterface::class));

        $ranked = $aggregator->rankRows([
            (object) ['user_id' => 10, 'username' => 'alice', 'date_month' => '2025-01', 'post_count' => 80],
            (object) ['user_id' => 20, 'username' => 'bob', 'date_month' => '2025-01', 'post_count' => 60],
            (object) ['user_id' => 20, 'username' => 'bob', 'date_month' => '2025-03', 'post_count' => 95],
            (object) ['user_id' => 10, 'username' => 'alice', 'date_month' => '2025-03', 'post_count' => 45],
        ]);

        $stubHistory = Mockery::mock(TopPosterHistoryAggregator::class);
        $stubHistory->shouldReceive('rankedEntriesForYear')->with(2025)->andReturn($ranked);

        $user = new User();
        $user->id = 10;

        $metric = new TopPosterAppearances($stubHistory);
        $this->assertSame('top_posters', $metric->key());
        $this->assertSame('afrux-top-posters-widget', $metric->requiredExtension());

        $result = $metric->calculate($user, 2025);

        $this->assertSame(2, $result['count']);
        $this->assertSame(1, $result['best_rank']);
        $this->assertSame(1, $result['first_place_count']);
        $this->assertSame(125, $result['total_posts_in_top']);
        $this->assertSame([
            ['month' => 1, 'date_month' => '2025-01', 'rank' => 1, 'post_count' => 80],
            ['month' => 3, 'date_month' => '2025-03', 'rank' => 2, 'post_count' => 45],
        ], $result['months']);
    }

    /** @test */
    public function computes_community_monthly_winners_and_hall_of_fame()
    {
        $aggregator = new TopPosterHistoryAggregator(Mockery::mock(ConnectionInterface::class));

        $ranked = $aggregator->rankRows([
            (object) ['user_id' => 10, 'username' => 'alice', 'display_name' => 'Alice A.', 'date_month' => '2025-01', 'post_count' => 80],
            (object) ['user_id' => 20, 'username' => 'bob', 'date_month' => '2025-01', 'post_count' => 60],
            (object) ['user_id' => 10, 'username' => 'alice', 'display_name' => 'Alice A.', 'date_month' => '2025-02', 'post_count' => 70],
            (object) ['user_id' => 30, 'username' => 'carol', 'date_month' => '2025-03', 'post_count' => 90],
            (object) ['user_id' => 20, 'username' => 'bob', 'date_month' => '2025-03', 'post_count' => 50],
        ]);

        $stubHistory = Mockery::mock(TopPosterHistoryAggregator::class);
        $stubHistory->shouldReceive('rankedEntriesForYear')->with(2025)->andReturn($ranked);

        $metric = new MonthlyTopPosters($stubHistory);
        $this->assertSame('monthly_top_posters', $metric->key());
        $this->assertSame('afrux-top-posters-widget', $metric->requiredExtension());

        $result = $metric->calculate(2025);

        $this->assertSame(3, $result['recorded_months']);
        $this->assertSame([
            [
                'month' => 1,
                'date_month' => '2025-01',
                'users' => [
                    ['rank' => 1, 'user_id' => 10, 'username' => 'alice', 'display_name' => 'Alice A.', 'post_count' => 80],
                    ['rank' => 2, 'user_id' => 20, 'username' => 'bob', 'display_name' => 'bob', 'post_count' => 60],
                ],
            ],
            [
                'month' => 2,
                'date_month' => '2025-02',
                'users' => [
                    ['rank' => 1, 'user_id' => 10, 'username' => 'alice', 'display_name' => 'Alice A.', 'post_count' => 70],
                ],
            ],
            [
                'month' => 3,
                'date_month' => '2025-03',
                'users' => [
                    ['rank' => 1, 'user_id' => 30, 'username' => 'carol', 'display_name' => 'carol', 'post_count' => 90],
                    ['rank' => 2, 'user_id' => 20, 'username' => 'bob', 'display_name' => 'bob', 'post_count' => 50],
                ],
            ],
        ], $result['months']);

        $this->assertSame([
            ['user_id' => 10, 'username' => 'alice', 'display_name' => 'Alice A.', 'appearances' => 2, 'first_place_count' => 2, 'best_rank' => 1, 'total_posts' => 150],
            ['user_id' => 20, 'username' => 'bob', 'display_name' => 'bob', 'appearances' => 2, 'first_place_count' => 0, 'best_rank' => 2, 'total_posts' => 110],
            ['user_id' => 30, 'username' => 'carol', 'display_name' => 'carol', 'appearances' => 1, 'first_place_count' => 1, 'best_rank' => 1, 'total_posts' => 90],
        ], $result['users']);
    }

    /** @test */
    public function caps_monthly_entries_at_five_per_month()
    {
        $aggregator = new TopPosterHistoryAggregator(Mockery::mock(ConnectionInterface::class));

        $ranked = $aggregator->rankRows([
            (object) ['user_id' => 1, 'username' => 'u1', 'date_month' => '2025-04', 'post_count' => 60],
            (object) ['user_id' => 2, 'username' => 'u2', 'date_month' => '2025-04', 'post_count' => 50],
            (object) ['user_id' => 3, 'username' => 'u3', 'date_month' => '2025-04', 'post_count' => 40],
            (object) ['user_id' => 4, 'username' => 'u4', 'date_month' => '2025-04', 'post_count' => 30],
            (object) ['user_id' => 5, 'username' => 'u5', 'date_month' => '2025-04', 'post_count' => 20],
            (object) ['user_id' => 6, 'username' => 'u6', 'date_month' => '2025-04', 'post_count' => 10],
            (object) ['user_id' => 7, 'username' => 'u7', 'date_month' => '2025-05', 'post_count' => 25],
        ]);

        $this->assertCount(6, $ranked);
        $this->assertSame([1, 2, 3, 4, 5, 7], array_column($ranked, 'user_id'));
        $this->assertSame([1, 2, 3, 4, 5, 1], array_column($ranked, 'rank'));
    }
}
